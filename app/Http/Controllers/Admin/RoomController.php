<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use App\Models\MapElement;
use App\Models\Wall;
use App\Support\RoomGeometrySynchronizer;
use App\Support\RoomDigitalSetupService;
use App\Support\RoomIdentityFields;
use App\Support\RoomArtifactCleanupService;
use App\Support\DigitalMapCanvasSettings;
use App\Support\DigitalMapEditorHistoryStore;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    /** Common facility choices shown in Create/Edit Room forms. */
    private const FACILITY_OPTIONS = [
        'AC', 'Kipas Angin', 'Wi-Fi', 'Komputer', 'Proyektor', 'Papan Tulis',
        'Whiteboard', 'Meja', 'Kursi', 'Lemari', 'Rak Buku', 'Pengeras Suara',
        'Speaker', 'Televisi', 'Printer', 'Scanner', 'CCTV', 'Lampu',
        'Stop Kontak', 'Meja Praktikum', 'Mikroskop', 'Peralatan Laboratorium',
        'Ring Basket', 'Tiang Bendera', 'Panggung', 'Tempat Sampah',
        'Etalase Makanan', 'Meja Kasir', 'Rak Penyimpanan',
    ];

    public function index(Map $map)
    {
        // Identitas yang pernah dibuat pada satu Room harus tersedia sebagai
        // kolom yang sama pada semua Room di Map ini.
        $identityService = app(RoomIdentityFields::class);
        $sharedRoomIdentityFields = $identityService->keysForMap($map);
        $identityService->propagateFieldsToAllRooms($map, $sharedRoomIdentityFields);

        $rooms = $map->rooms()->latest()->get();
        $mapRooms = $rooms;

        // Kirim opsi fasilitas ke Blade dan pertahankan fasilitas khusus yang
        // sudah tersimpan agar tetap bisa dipilih saat mengedit Room.

        $facilityOptions = collect(self::FACILITY_OPTIONS)
            ->merge($rooms->flatMap(fn (Room $room) => is_array($room->facilities) ? $room->facilities : []))
            ->map(fn ($facility) => trim((string) $facility))
            ->filter()
            ->unique(fn ($facility) => mb_strtolower($facility))
            ->sort()
            ->values()
            ->all();

        return view('admin.rooms.index', compact('map', 'rooms', 'mapRooms', 'facilityOptions', 'sharedRoomIdentityFields'));
    }

    public function store(Request $request, Map $map)
    {
        $canvasBounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxX = $canvasBounds['max_x'];
        $maxY = $canvasBounds['max_y'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:100',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',
            'custom_fields' => 'nullable|string|max:12000',

            // Posisi boleh kosong ketika pertama dibuat
            'x' => ['nullable', 'numeric', 'min:0', 'max:' . $maxX],
            'y' => ['nullable', 'numeric', 'min:0', 'max:' . $maxY],
            'width' => ['nullable', 'numeric', 'min:0', 'max:' . $maxX],
            'height' => ['nullable', 'numeric', 'min:0', 'max:' . $maxY],

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $this->assertRoomCodeAvailable($map, $validated['code'] ?? null);

        $submittedFacilities = array_merge(
            preg_split('/[\r\n,;]+/', (string) ($validated['facilities_text'] ?? '')) ?: [],
            $validated['facility_options'] ?? []
        );
        $validated['facilities'] = $this->normalizeFacilities(implode("\n", $submittedFacilities));
        $validated['custom_fields'] = app(RoomIdentityFields::class)->mergeDefaults(
            $map,
            $this->normalizeCustomFields($validated['custom_fields'] ?? null)
        );
        unset($validated['facilities_text'], $validated['facility_options']);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('room-photos', 'public');
        }
        unset($validated['photo']);

        // Posisi default kalau belum ditentukan
        $validated['x'] = $validated['x'] ?? 5;
        $validated['y'] = $validated['y'] ?? 5;
        $validated['width'] = $validated['width'] ?? 10;
        $validated['height'] = $validated['height'] ?? 8;

        if ((float) $validated['x'] + (float) $validated['width'] > $maxX + 0.0001
            || (float) $validated['y'] + (float) $validated['height'] > $maxY + 0.0001) {
            throw ValidationException::withMessages([
                'x' => ['Posisi dan ukuran Room harus berada di dalam bidang denah.'],
            ]);
        }

        $createdRoom = DB::transaction(function () use ($map, $validated): Room {
            $room = $map->rooms()->create($validated);
            // Room yang dibuat dari halaman Kelola Ruangan juga langsung
            // mendapatkan empat Wall perimeter dan pintu awal bila diperlukan.
            app(RoomDigitalSetupService::class)->ensure($room);
            return $room->fresh();
        }, 3);
        app(RoomIdentityFields::class)->propagateFieldsToAllRooms(
            $map,
            is_array($createdRoom->custom_fields) ? $createdRoom->custom_fields : []
        );

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', 'Ruangan berhasil ditambahkan bersama Wall dan pintu awal yang diperlukan.');
    }

    public function update(Request $request, Map $map, Room $room)
    {
        // Pastikan room memang milik map tersebut
        if ($room->map_id !== $map->id) {
            abort(404);
        }

        $canvasBounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxX = $canvasBounds['max_x'];
        $maxY = $canvasBounds['max_y'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:100',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',
            'custom_fields' => 'nullable|string|max:12000',

            'x' => ['required', 'numeric', 'min:0', 'max:' . $maxX],
            'y' => ['required', 'numeric', 'min:0', 'max:' . $maxY],
            'width' => ['required', 'numeric', 'min:0', 'max:' . $maxX],
            'height' => ['required', 'numeric', 'min:0', 'max:' . $maxY],

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_photo' => 'sometimes|boolean',
        ]);
        $this->assertRoomCodeAvailable($map, $validated['code'] ?? null, (int) $room->id);

        if ((float) $validated['x'] + (float) $validated['width'] > $maxX + 0.0001
            || (float) $validated['y'] + (float) $validated['height'] > $maxY + 0.0001) {
            throw ValidationException::withMessages([
                'x' => ['Posisi dan ukuran Room harus berada di dalam bidang denah.'],
            ]);
        }

        $editorHistory = app(DigitalMapEditorHistoryStore::class)->validateOptional($request);
        // Drag/Undo/Redo satu Room dari Digital Map mengirim satu geometri final
        // setelah pointer dilepas. Gunakan jalur RoomGeometrySynchronizer yang
        // hanya memproses relasi Room tersebut, bukan resolver seluruh denah.
        $fastRoomEdit = $request->boolean('editor_fast_save') && $editorHistory === null;
        $oldPhotoPath = $room->photo_path;

        if ($request->has('facilities_text') || $request->has('facility_options')) {
            $submittedFacilities = array_merge(
                preg_split('/[\r\n,;]+/', (string) ($validated['facilities_text'] ?? '')) ?: [],
                $validated['facility_options'] ?? []
            );
            $validated['facilities'] = $this->normalizeFacilities(implode("\n", $submittedFacilities));
        }
        if (array_key_exists('custom_fields', $validated)) {
            $validated['custom_fields'] = app(RoomIdentityFields::class)->mergeDefaults(
                $map,
                $this->normalizeCustomFields($validated['custom_fields'])
            );
        }
        unset($validated['facilities_text'], $validated['facility_options'], $validated['remove_photo']);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('room-photos', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $validated['photo_path'] = null;
        }
        unset($validated['photo']);

        // Posisi Room pada halaman Rooms menjadi sumber perubahan utama.
        // Transformasi Wall/area/fasilitas dilakukan SEBELUM nilai Room ditimpa,
        // agar koordinat lama masih tersedia sebagai dasar perhitungan.
        $syncResult = DB::transaction(function () use ($map, $room, &$validated, $editorHistory, $fastRoomEdit): array {
            $lockedRoom = Room::query()
                ->where('map_id', $map->id)
                ->whereKey($room->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!isset($validated['floor']) || trim((string) $validated['floor']) === '') {
                $validated['floor'] = $lockedRoom->floor ?: 'Lantai 1';
            }

            $geometry = [
                'x' => (float) $validated['x'],
                'y' => (float) $validated['y'],
                'width' => (float) $validated['width'],
                'height' => (float) $validated['height'],
            ];

            $roomSync = app(RoomGeometrySynchronizer::class)->transform(
                $lockedRoom,
                $geometry,
                $validated['floor'],
                $fastRoomEdit
            );

            // Synchronizer sudah mengubah geometri/floor. Simpan juga informasi
            // Room (nama, kode, fasilitas, foto, deskripsi) dalam transaksi sama.
            $lockedRoom->fill($validated)->save();
            $freshRoom = $lockedRoom->fresh();

            $roomElement = $map->mapElements()
                ->where('type', 'room')
                ->where('room_id', $freshRoom->id)
                ->first();

            // Read back only this Room's attachments for the open visitor tab.
            // The fast synchronizer already skips whole-map resolver work.
            // AI Wall disimpan di tabel walls, terpisah dari map_elements.
            // Kirim kembali titik final agar preview dapat mengoreksi koordinat lokal.
            $syncedAiWalls = Wall::query()
                ->where('map_id', $map->id)
                ->where('room_id', $freshRoom->id)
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

            $syncedElements = $map->mapElements()
                ->where('room_id', $freshRoom->id)
                ->where('type', '!=', 'room')
                ->orderBy('id')
                ->get(['id', 'room_id', 'type', 'x', 'y', 'width', 'height', 'points', 'floor'])
                ->map(fn (MapElement $element) => [
                    'id' => (int) $element->id,
                    'room_id' => (int) $element->room_id,
                    'type' => $element->type,
                    'x' => $element->x === null ? null : (float) $element->x,
                    'y' => $element->y === null ? null : (float) $element->y,
                    'width' => $element->width === null ? null : (float) $element->width,
                    'height' => $element->height === null ? null : (float) $element->height,
                    'points' => $element->points,
                    'floor' => $freshRoom->floor ?: 'Lantai 1',
                ])
                ->values()
                ->all();

            $editorHistorySaved = null;
            if ($editorHistory !== null) {
                $editorHistorySaved = app(DigitalMapEditorHistoryStore::class)->persist(
                    $map,
                    (int) auth()->id(),
                    $editorHistory
                );
                if (!$editorHistorySaved) {
                    throw new \RuntimeException('Riwayat Undo/Redo tidak tersedia; perubahan geometri dibatalkan.');
                }
            }

            return [
                'room' => $freshRoom,
                'room_sync' => $roomSync,
                'room_element' => $roomElement,
                'synced_elements' => $syncedElements,
                'synced_ai_walls' => $syncedAiWalls,
                'editor_history_saved' => $editorHistorySaved,
            ];
        }, 3);

        $room = $syncResult['room'];
        app(RoomIdentityFields::class)->propagateFieldsToAllRooms(
            $map,
            is_array($room->custom_fields) ? $room->custom_fields : []
        );

        if ($oldPhotoPath && $oldPhotoPath !== $room->photo_path) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $message = "Ruangan {$room->name} berhasil diperbarui.";

        // Drag dari halaman Rooms menggunakan fetch JSON. Kirim geometri final
        // supaya tab Digital Map dan Welcome bisa memperbarui SVG saat itu juga.
        if ($request->expectsJson()) {
            $roomElement = $syncResult['room_element'];

            return response()->json([
                'success' => true,
                'message' => $message,
                'mapId' => (int) $map->id,
                'room' => [
                    'id' => (int) $room->id,
                    'name' => (string) $room->name,
                    'code' => $room->code,
                    'floor' => $room->floor ?: 'Lantai 1',
                    'x' => (float) $room->x,
                    'y' => (float) $room->y,
                    'width' => (float) $room->width,
                    'height' => (float) $room->height,
                ],
                'roomElement' => $roomElement ? [
                    'id' => (int) $roomElement->id,
                    'room_id' => (int) $roomElement->room_id,
                    'type' => 'room',
                    'x' => (float) $roomElement->x,
                    'y' => (float) $roomElement->y,
                    'width' => (float) $roomElement->width,
                    'height' => (float) $roomElement->height,
                    'floor' => $room->floor ?: 'Lantai 1',
                ] : null,
                'roomGeometry' => [
                    'x' => (float) $room->x,
                    'y' => (float) $room->y,
                    'width' => (float) $room->width,
                    'height' => (float) $room->height,
                    'floor' => $room->floor ?: 'Lantai 1',
                ],
                'roomSync' => $syncResult['room_sync'],
                'syncedElements' => $syncResult['synced_elements'],
                'syncedAiWalls' => $syncResult['synced_ai_walls'],
                'editor_history_saved' => $syncResult['editor_history_saved'],
            ]);
        }

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', $message);
    }

    public function destroy(Map $map, Room $room)
    {
        if ((int) $room->map_id !== (int) $map->id) {
            abort(404);
        }

        $cleanup = app(RoomArtifactCleanupService::class)->delete($map, $room);
        if ($cleanup['photo_path']) {
            Storage::disk('public')->delete($cleanup['photo_path']);
        }

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', "Ruangan {$cleanup['name']} dan seluruh elemen yang terikat berhasil dihapus.");
    }



    private function assertRoomCodeAvailable(Map $map, ?string $code, ?int $ignoreRoomId = null): void
    {
        $normalized = mb_strtolower(trim((string) $code));
        if ($normalized === '') return;

        $query = Room::query()
            ->where('map_id', $map->id)
            ->whereRaw('LOWER(TRIM(code)) = ?', [$normalized]);
        if ($ignoreRoomId) $query->where('id', '!=', $ignoreRoomId);

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'code' => ['Kode ruangan sudah digunakan. Gunakan kode yang berbeda.'],
            ]);
        }
    }

    /** Decode and sanitize user-defined identity fields stored as a JSON object. */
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

    /** Normalize admin-entered facilities into a unique array. */
    private function normalizeFacilities(?string $input): array
    {
        return collect(preg_split('/[\r\n,;]+/', (string) $input) ?: [])
            ->map(fn ($facility) => trim($facility))
            ->filter()
            ->unique(fn ($facility) => mb_strtolower($facility))
            ->take(30)
            ->values()
            ->all();
    }
}
