<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use App\Support\DigitalMapCanvasSettings;
use App\Support\DigitalMapEditorHistoryStore;
use App\Support\RoomDigitalSetupService;
use App\Support\RoomIdentityFields;
use App\Support\RoomArtifactCleanupService;
use App\Support\RoomGeometrySynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DigitalMapRoomController extends Controller
{
    /** Add or remove an identity key on every Room belonging to this Map. */
    public function syncIdentityField(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|in:add,remove',
            'label' => 'required|string|max:80',
        ]);
        $label = trim($validated['label']);
        if ($label === '') {
            return response()->json(['message' => 'Nama identitas tidak boleh kosong.'], 422);
        }

        $result = DB::transaction(function () use ($map, $validated, $label): array {
            $rooms = Room::query()->where('map_id', $map->id)->orderBy('id')->lockForUpdate()->get();
            $allFields = app(RoomIdentityFields::class)->keysForMap($map);
            $existingLabel = null;
            foreach (array_keys($allFields) as $knownLabel) {
                if (mb_strtolower($knownLabel) === mb_strtolower($label)) {
                    $existingLabel = $knownLabel;
                    break;
                }
            }

            if ($validated['action'] === 'add') {
                if ($existingLabel === null && count($allFields) >= 30) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'label' => ['Maksimal 30 identitas tambahan per Room. Hapus identitas yang tidak digunakan terlebih dahulu.'],
                    ]);
                }
                $finalLabel = $existingLabel ?? $label;
                foreach ($rooms as $room) {
                    $fields = is_array($room->custom_fields) ? $room->custom_fields : [];
                    $preservedValue = '';
                    foreach ($fields as $key => $value) {
                        if (mb_strtolower(trim((string) $key)) === mb_strtolower($finalLabel)) {
                            $preservedValue = is_scalar($value) ? (string) $value : '';
                            unset($fields[$key]);
                        }
                    }
                    $fields[$finalLabel] = $preservedValue;
                    $room->forceFill(['custom_fields' => array_slice($fields, 0, 30, true)])->save();
                }
                $message = "Identitas {$finalLabel} ditambahkan ke semua {$rooms->count()} Room.";
            } else {
                $finalLabel = $existingLabel ?? $label;
                foreach ($rooms as $room) {
                    $fields = is_array($room->custom_fields) ? $room->custom_fields : [];
                    foreach (array_keys($fields) as $key) {
                        if (mb_strtolower(trim((string) $key)) === mb_strtolower($finalLabel)) unset($fields[$key]);
                    }
                    $room->forceFill(['custom_fields' => $fields])->save();
                }
                $message = "Identitas {$finalLabel} dihapus dari semua {$rooms->count()} Room.";
            }

            $freshRooms = Room::query()->where('map_id', $map->id)->orderBy('id')->get();
            return [
                'message' => $message,
                'fields' => app(RoomIdentityFields::class)->keysForMap($map),
                'rooms' => $freshRooms->map(fn (Room $room) => [
                    'id' => (int) $room->id,
                    'custom_fields' => is_array($room->custom_fields) ? $room->custom_fields : [],
                ])->values()->all(),
            ];
        }, 3);

        return response()->json(['success' => true] + $result);
    }

    public function store(Request $request, Map $map): JsonResponse
    {
        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0|max:5000',
            'custom_fields' => 'nullable|string|max:12000',
            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'requires_door' => 'sometimes|boolean',
            'x' => ['required', 'numeric', 'min:0', 'max:' . $canvasWidth],
            'y' => ['required', 'numeric', 'min:0', 'max:' . $canvasHeight],
            'width' => ['required', 'numeric', 'min:10', 'max:' . $canvasWidth],
            'height' => ['required', 'numeric', 'min:10', 'max:' . $canvasHeight],
        ]);

        $x = (float) $validated['x'];
        $y = (float) $validated['y'];
        $width = (float) $validated['width'];
        $height = (float) $validated['height'];
        if ($x + $width > $canvasWidth + 0.001 || $y + $height > $canvasHeight + 0.001) {
            return response()->json(['success' => false, 'message' => 'Batas Room melewati area denah.'], 422);
        }

        $facilities = $this->normalizeFacilities((string) ($validated['facilities_text'] ?? ''));
        $roomData = [
            'name' => trim($validated['name']),
            'code' => $this->nullableTrim($validated['code'] ?? null),
            'floor' => $validated['floor'],
            'function' => $this->nullableTrim($validated['function'] ?? null),
            'capacity' => $validated['capacity'] ?? null,
            'custom_fields' => app(RoomIdentityFields::class)->mergeDefaults(
                $map,
                $this->normalizeCustomFields($validated['custom_fields'] ?? null)
            ),
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'facilities' => $facilities,
            'requires_door' => array_key_exists('requires_door', $validated)
                ? (bool) $validated['requires_door']
                : !$this->isOutdoorRoom($validated['name'], $validated['function'] ?? null),
            'label_visible' => true,
            'x' => round($x / 12, 4),
            'y' => round($y / 7, 4),
            'width' => round($width / 12, 4),
            'height' => round($height / 7, 4),
        ];

        $result = DB::transaction(function () use ($map, $roomData, $x, $y, $width, $height): array {
            $room = $map->rooms()->create($roomData);
            $element = $map->mapElements()->create([
                'room_id' => $room->id,
                'type' => 'room',
                'name' => $room->name,
                'floor' => $room->floor,
                'x' => round($x, 4),
                'y' => round($y, 4),
                'width' => round($width, 4),
                'height' => round($height, 4),
                'fill' => '#bfdbfe',
                'stroke' => '#2563eb',
                'stroke_width' => 2,
                'z_index' => 10,
                'metadata' => ['show_label' => true],
            ]);

            $setup = app(RoomDigitalSetupService::class)->ensure($room);

            return [
                'room' => $room->fresh(),
                'element' => $element->fresh(),
                'setup' => $setup,
            ];
        }, 3);

        app(RoomIdentityFields::class)->propagateFieldsToAllRooms(
            $map,
            is_array($result['room']->custom_fields) ? $result['room']->custom_fields : []
        );

        return response()->json([
            'success' => true,
            'message' => 'Room berhasil dibuat. Empat sisi Wall dibuat otomatis.' . ($result['setup']['created_door'] ? ' Pintu awal juga dibuat otomatis.' : ''),
            'room' => $result['room'],
            'element' => $result['element'],
            'auto_setup' => $result['setup'],
        ], 201);
    }

    /**
     * Update metadata for several Rooms in one transaction. Each row keeps its
     * own name and properties; this is a batch editor, not a shared-value form.
     */
    public function bulkUpdate(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'rooms' => 'required|array|min:1|max:100',
            'rooms.*.id' => 'required|integer|distinct',
            'rooms.*.name' => 'required|string|max:255',
            'rooms.*.code' => 'nullable|string|max:50',
            'rooms.*.floor' => 'required|string|in:Lantai 1,Lantai 2',
            'rooms.*.function' => 'nullable|string|max:255',
            'rooms.*.capacity' => 'nullable|integer|min:0|max:5000',
            'rooms.*.custom_fields' => 'nullable|string|max:12000',
            'rooms.*.description' => 'nullable|string|max:5000',
            'rooms.*.facilities_text' => 'nullable|string|max:4000',
            'rooms.*.requires_door' => 'required|boolean',
        ]);

        $identityService = app(RoomIdentityFields::class);
        $sharedIdentityFields = $identityService->keysForMap($map);
        foreach ($validated['rooms'] as $row) {
            foreach ($this->normalizeCustomFields($row['custom_fields'] ?? null) as $label => $_value) {
                if (!$identityService->hasLabel($sharedIdentityFields, (string) $label)) {
                    $sharedIdentityFields[$label] = '';
                }
            }
        }
        $sharedIdentityFields = array_slice($sharedIdentityFields, 0, 30, true);
        $updatedRooms = DB::transaction(function () use ($map, $validated, $sharedIdentityFields): array {
            $result = [];

            foreach ($validated['rooms'] as $row) {
                $room = Room::query()
                    ->where('map_id', $map->id)
                    ->whereKey((int) $row['id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $previousRequiresDoor = (bool) $room->requires_door;
                $nextFloor = $row['floor'];

                // Pindah lantai lewat synchronizer agar seluruh elemen yang
                // terikat tetap memakai floor Room yang sama.
                if ((string) ($room->floor ?: 'Lantai 1') !== $nextFloor) {
                    app(RoomGeometrySynchronizer::class)->transform($room, [
                        'x' => (float) $room->x,
                        'y' => (float) $room->y,
                        'width' => (float) $room->width,
                        'height' => (float) $room->height,
                    ], $nextFloor, true);
                }

                $room->forceFill([
                    'name' => trim($row['name']),
                    'code' => $this->nullableTrim($row['code'] ?? null),
                    'floor' => $nextFloor,
                    'function' => $this->nullableTrim($row['function'] ?? null),
                    'capacity' => $row['capacity'] ?? null,
                    'custom_fields' => $this->mergeIdentityDefaults(
                        $this->normalizeCustomFields($row['custom_fields'] ?? null),
                        $sharedIdentityFields
                    ),
                    'description' => $this->nullableTrim($row['description'] ?? null),
                    'facilities' => $this->normalizeFacilities((string) ($row['facilities_text'] ?? '')),
                    'requires_door' => (bool) $row['requires_door'],
                ])->save();

                $map->mapElements()
                    ->where('room_id', $room->id)
                    ->where('type', 'room')
                    ->update([
                        'name' => $room->name,
                        'floor' => $room->floor,
                        'updated_at' => now(),
                    ]);

                if ($previousRequiresDoor !== (bool) $room->requires_door) {
                    app(RoomDigitalSetupService::class)->ensure($room->fresh());
                }

                $fresh = $room->fresh();
                $result[] = [
                    'id' => (int) $fresh->id,
                    'name' => (string) $fresh->name,
                    'code' => $fresh->code,
                    'floor' => $fresh->floor ?: 'Lantai 1',
                    'function' => $fresh->function,
                    'capacity' => $fresh->capacity,
                    'custom_fields' => $fresh->custom_fields ?? [],
                    'description' => $fresh->description,
                    'facilities_text' => is_array($fresh->facilities) ? implode("\n", $fresh->facilities) : '',
                    'requires_door' => (bool) $fresh->requires_door,
                    'x' => (float) $fresh->x,
                    'y' => (float) $fresh->y,
                    'width' => (float) $fresh->width,
                    'height' => (float) $fresh->height,
                ];
            }

            return $result;
        }, 3);

        $identityService->propagateFieldsToAllRooms($map, $sharedIdentityFields);
        $identityRooms = $map->rooms()->orderBy('id')->get(['id', 'custom_fields'])->map(fn (Room $room) => [
            'id' => (int) $room->id,
            'custom_fields' => is_array($room->custom_fields) ? $room->custom_fields : [],
        ])->values()->all();

        return response()->json([
            'success' => true,
            'message' => count($updatedRooms) . ' Room berhasil diperbarui.',
            'rooms' => $updatedRooms,
            'identity_fields' => $identityService->keysForMap($map),
            'identity_rooms' => $identityRooms,
        ]);
    }

    /**
     * Save several Room geometries and the editor history in one transaction.
     * Geometry is submitted in the current logical canvas coordinates.
     */
    public function bulkGeometryUpdate(Request $request, Map $map): JsonResponse
    {
        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];

        $validated = $request->validate([
            'rooms' => ['required', 'array', 'min:1', 'max:100'],
            'rooms.*.id' => ['required', 'integer', 'distinct'],
            'rooms.*.x' => ['required', 'numeric', 'min:0', 'max:' . $canvasWidth],
            'rooms.*.y' => ['required', 'numeric', 'min:0', 'max:' . $canvasHeight],
            'rooms.*.width' => ['required', 'numeric', 'min:10', 'max:' . $canvasWidth],
            'rooms.*.height' => ['required', 'numeric', 'min:10', 'max:' . $canvasHeight],
        ]);
        $editorHistory = app(DigitalMapEditorHistoryStore::class)->validateOptional($request);

        foreach ($validated['rooms'] as $row) {
            if ((float) $row['x'] + (float) $row['width'] > $canvasWidth + 0.001
                || (float) $row['y'] + (float) $row['height'] > $canvasHeight + 0.001) {
                return response()->json([
                    'success' => false,
                    'message' => 'Salah satu Room melewati batas area denah.',
                ], 422);
            }
        }

        $transactionResult = DB::transaction(function () use ($map, $validated, $editorHistory): array {
            $result = [];
            $synchronizer = app(RoomGeometrySynchronizer::class);

            foreach ($validated['rooms'] as $row) {
                $room = Room::query()
                    ->where('map_id', $map->id)
                    ->whereKey((int) $row['id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $synchronizer->transform($room, [
                    'x' => (float) $row['x'] / 12.0,
                    'y' => (float) $row['y'] / 7.0,
                    'width' => (float) $row['width'] / 12.0,
                    'height' => (float) $row['height'] / 7.0,
                ], $room->floor ?: 'Lantai 1', true);

                $fresh = $room->fresh();
                $roomElement = $map->mapElements()
                    ->where('type', 'room')
                    ->where('room_id', $fresh->id)
                    ->first();
                $syncedElements = $map->mapElements()
                    ->where('room_id', $fresh->id)
                    ->where('type', '!=', 'room')
                    ->orderBy('id')
                    ->get(['id', 'room_id', 'type', 'x', 'y', 'width', 'height', 'points', 'floor', 'metadata'])
                    ->map(fn (MapElement $element) => [
                        'id' => (int) $element->id,
                        'room_id' => (int) $element->room_id,
                        'type' => $element->type,
                        'x' => $element->x === null ? null : (float) $element->x,
                        'y' => $element->y === null ? null : (float) $element->y,
                        'width' => $element->width === null ? null : (float) $element->width,
                        'height' => $element->height === null ? null : (float) $element->height,
                        'points' => $element->points,
                        'room_filling_artwork' => $element->type === 'facility'
                            && in_array(strtolower((string) data_get($element->metadata, 'design', '')), ['field', 'basketball'], true),
                        'floor' => $fresh->floor ?: 'Lantai 1',
                    ])
                    ->values()
                    ->all();
                $syncedAiWalls = Wall::query()
                    ->where('map_id', $map->id)
                    ->where('room_id', $fresh->id)
                    ->orderBy('id')
                    ->get(['id', 'room_id', 'ai_batch_id', 'x1', 'y1', 'x2', 'y2', 'type', 'side', 'confidence', 'reason'])
                    ->map(fn (Wall $wall) => [
                        'id' => (int) $wall->id,
                        'room_id' => (int) $wall->room_id,
                        'ai_batch_id' => $wall->ai_batch_id,
                        'x1' => (float) $wall->x1,
                        'y1' => (float) $wall->y1,
                        'x2' => (float) $wall->x2,
                        'y2' => (float) $wall->y2,
                        'type' => $wall->type,
                        'side' => $wall->side,
                        'confidence' => $wall->confidence === null ? null : (float) $wall->confidence,
                        'reason' => $wall->reason,
                    ])
                    ->values()
                    ->all();

                $result[] = [
                    'id' => (int) $fresh->id,
                    'name' => (string) $fresh->name,
                    'floor' => $fresh->floor ?: 'Lantai 1',
                    'x' => $roomElement ? (float) $roomElement->x : (float) $fresh->x * 12.0,
                    'y' => $roomElement ? (float) $roomElement->y : (float) $fresh->y * 7.0,
                    'width' => $roomElement ? (float) $roomElement->width : (float) $fresh->width * 12.0,
                    'height' => $roomElement ? (float) $roomElement->height : (float) $fresh->height * 7.0,
                    'room' => [
                        'id' => (int) $fresh->id,
                        'name' => (string) $fresh->name,
                        'floor' => $fresh->floor ?: 'Lantai 1',
                        'x' => (float) $fresh->x,
                        'y' => (float) $fresh->y,
                        'width' => (float) $fresh->width,
                        'height' => (float) $fresh->height,
                    ],
                    'room_element' => $roomElement ? [
                        'id' => (int) $roomElement->id,
                        'room_id' => (int) $fresh->id,
                        'floor' => $fresh->floor ?: 'Lantai 1',
                        'x' => (float) $roomElement->x,
                        'y' => (float) $roomElement->y,
                        'width' => (float) $roomElement->width,
                        'height' => (float) $roomElement->height,
                    ] : null,
                    'synced_elements' => $syncedElements,
                    'synced_ai_walls' => $syncedAiWalls,
                ];
            }

            $editorHistorySaved = null;
            if ($editorHistory !== null) {
                $editorHistorySaved = app(DigitalMapEditorHistoryStore::class)->persist(
                    $map,
                    (int) auth()->id(),
                    $editorHistory
                );
                if (!$editorHistorySaved) {
                    throw new \RuntimeException('Riwayat Undo/Redo tidak tersedia; perpindahan beberapa Room dibatalkan.');
                }
            }

            return ['rooms' => $result, 'editor_history_saved' => $editorHistorySaved];
        }, 3);

        $updatedRooms = $transactionResult['rooms'];

        return response()->json([
            'success' => true,
            'message' => count($updatedRooms) . ' Room berhasil disimpan bersama objek terikatnya.',
            'rooms' => $updatedRooms,
            'editor_history_saved' => $transactionResult['editor_history_saved'],
        ]);
    }

    /**
     * Update only the facilities field for several rooms. No other metadata,
     * geometry, doors, walls, or attached map elements are modified.
     */
    public function bulkUpdateFacilities(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'room_ids' => ['required', 'array', 'min:1', 'max:100'],
            'room_ids.*' => ['required', 'integer', 'distinct'],
            'operation' => ['required', 'string', 'in:add,remove,replace'],
            'facilities' => ['present', 'array', 'max:30'],
            'facilities.*' => ['required', 'string', 'max:80'],
        ]);

        $selectedFacilities = $this->normalizeFacilities(implode("\n", $validated['facilities']));
        if ($validated['operation'] !== 'replace' && $selectedFacilities === []) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu fasilitas untuk ditambahkan atau dihapus.',
            ], 422);
        }

        $updatedRooms = DB::transaction(function () use ($map, $validated, $selectedFacilities): array {
            $updated = [];
            $selectedKeys = array_map(fn ($value) => mb_strtolower($value), $selectedFacilities);

            foreach ($validated['room_ids'] as $roomId) {
                $room = Room::query()
                    ->where('map_id', $map->id)
                    ->whereKey((int) $roomId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = is_array($room->facilities) ? $room->facilities : [];
                $existing = $this->normalizeFacilities(implode("\n", array_map('strval', $existing)));

                $next = match ($validated['operation']) {
                    'add' => $this->normalizeFacilities(implode("\n", [...$existing, ...$selectedFacilities])),
                    'remove' => array_values(array_filter($existing, function ($facility) use ($selectedKeys): bool {
                        return !in_array(mb_strtolower($facility), $selectedKeys, true);
                    })),
                    'replace' => $selectedFacilities,
                };

                $room->forceFill(['facilities' => $next])->save();
                $fresh = $room->fresh();
                $updated[] = [
                    'id' => (int) $fresh->id,
                    'name' => (string) $fresh->name,
                    'facilities' => is_array($fresh->facilities) ? $fresh->facilities : [],
                ];
            }

            return $updated;
        }, 3);

        return response()->json([
            'success' => true,
            'message' => count($updatedRooms) . ' Room berhasil diperbarui. Hanya data fasilitas yang diubah.',
            'rooms' => $updatedRooms,
        ]);
    }

    public function update(Request $request, Map $map, Room $room): JsonResponse
    {
        if ((int) $room->map_id !== (int) $map->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0|max:5000',
            'custom_fields' => 'nullable|string|max:12000',
            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'requires_door' => 'sometimes|boolean',
        ]);

        $updatedRoom = DB::transaction(function () use ($map, $room, $validated): Room {
            $lockedRoom = Room::query()
                ->where('map_id', $map->id)
                ->whereKey($room->id)
                ->lockForUpdate()
                ->firstOrFail();

            $floor = $validated['floor'];
            if ((string) ($lockedRoom->floor ?: 'Lantai 1') !== $floor) {
                app(RoomGeometrySynchronizer::class)->transform($lockedRoom, [
                    'x' => (float) $lockedRoom->x,
                    'y' => (float) $lockedRoom->y,
                    'width' => (float) $lockedRoom->width,
                    'height' => (float) $lockedRoom->height,
                ], $floor, true);
            }

            $lockedRoom->fill([
                'name' => trim($validated['name']),
                'code' => $this->nullableTrim($validated['code'] ?? null),
                'floor' => $floor,
                'function' => $this->nullableTrim($validated['function'] ?? null),
                'capacity' => $validated['capacity'] ?? null,
                'custom_fields' => app(RoomIdentityFields::class)->mergeDefaults(
                    $map,
                    $this->normalizeCustomFields($validated['custom_fields'] ?? null)
                ),
                'description' => $this->nullableTrim($validated['description'] ?? null),
                'facilities' => $this->normalizeFacilities((string) ($validated['facilities_text'] ?? '')),
                'requires_door' => array_key_exists('requires_door', $validated)
                    ? (bool) $validated['requires_door']
                    : (bool) $lockedRoom->requires_door,
            ])->save();
            app(RoomIdentityFields::class)->propagateFieldsToAllRooms(
                $map,
                is_array($lockedRoom->custom_fields) ? $lockedRoom->custom_fields : []
            );

            // Saat admin mengaktifkan opsi pintu pada panel informasi, buat
            // pintu awal jika belum ada. Wall yang sudah ada tidak digandakan.
            $setup = app(RoomDigitalSetupService::class)->ensure($lockedRoom);

            $map->mapElements()
                ->where('room_id', $lockedRoom->id)
                ->where('type', 'room')
                ->update([
                    'name' => $lockedRoom->name,
                    'floor' => $lockedRoom->floor,
                    'updated_at' => now(),
                ]);

            return $lockedRoom->fresh();
        }, 3);

        return response()->json([
            'success' => true,
            'message' => "Informasi {$updatedRoom->name} berhasil diperbarui.",
            'room' => $updatedRoom,
        ]);
    }

    public function destroy(Map $map, Room $room): JsonResponse
    {
        if ((int) $room->map_id !== (int) $map->id) {
            abort(404);
        }

        $cleanup = app(RoomArtifactCleanupService::class)->delete($map, $room);
        if ($cleanup['photo_path']) {
            Storage::disk('public')->delete($cleanup['photo_path']);
        }

        return response()->json([
            'success' => true,
            'message' => "Room {$cleanup['name']} dan seluruh elemen yang terikat berhasil dihapus.",
            'deleted' => $cleanup['deleted'],
        ]);
    }


    private function mergeIdentityDefaults(array $fields, array $defaults): array
    {
        foreach ($defaults as $label => $_emptyValue) {
            $found = false;
            foreach (array_keys($fields) as $existing) {
                if (mb_strtolower(trim((string) $existing)) === mb_strtolower((string) $label)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) $fields[$label] = '';
        }
        return array_slice($fields, 0, 30, true);
    }

    private function normalizeCustomFields(mixed $input): array
    {
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($input)) return [];

        $result = [];
        foreach ($input as $key => $value) {
            if (!is_scalar($key) || !is_scalar($value)) continue;
            $label = trim((string) $key);
            $text = trim((string) $value);
            if ($label === '') continue;
            $result[mb_substr($label, 0, 80)] = mb_substr($text, 0, 500);
            if (count($result) >= 30) break;
        }
        return $result;
    }

    private function isOutdoorRoom(string $name, ?string $function = null): bool
    {
        $roomText = mb_strtolower(trim($name . ' ' . (string) $function));

        return preg_match('/lapangan|parkir|taman|halaman|area luar|gerbang|tugu|upacara|sepeda|padmasana|basket|futsal|voli/i', $roomText) === 1;
    }

    private function normalizeFacilities(string $input): array
    {
        return collect(preg_split('/[\r\n,;]+/', $input) ?: [])
            ->map(fn ($value) => trim($value))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->take(30)
            ->values()
            ->all();
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
