<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\Wall;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\DigitalMapEditorHistoryStore;
use App\Support\RoomGeometrySynchronizer;
use App\Support\DigitalMapCanvasSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DigitalMapElementController extends Controller
{
    /**
     * Simpan elemen digital baru.
     */
    public function store(Request $request, Map $map)
    {
        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];

        $validated = $request->validate([
            'type' => 'required|string|in:room,wall,door,area,corridor,stairs,facility,label',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'name' => 'nullable|string|max:255',

            'x' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasWidth],
            'y' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasHeight],
            'width' => ['nullable', 'numeric', 'min:1', 'max:' . $canvasWidth],
            'height' => ['nullable', 'numeric', 'min:1', 'max:' . $canvasHeight],

            'points' => 'nullable|array',

            'rotation' => 'nullable|numeric',
            'fill' => 'nullable|string|max:255',
            'stroke' => 'nullable|string|max:255',
            'stroke_width' => 'nullable|numeric|min:0|max:50',
            'z_index' => 'nullable|integer',

            'metadata' => 'nullable|array',
            'metadata.design' => 'nullable|string|in:default,basketball,field,wc,padmasana,tugu,parking,garden,canteen,classroom,aula,laboratory,computer-lab,library,office,prayer-room,storage,clinic,meeting-room,music-room,badminton-court,volleyball-court,futsal-court,science-lab,language-lab,auditorium,security-post,canteen-kitchen,bicycle-parking,workshop,lobby,cooperative,reception,canteen-seating,science-storage,changing-room,playground,amphitheater,toilet-public,classroom-exam,canteen-counter,motorcycle-parking,garden-courtyard,reading-lounge,science-practical,school-gate,flag-field,staff-room,toilet-accessible,chemistry-lab,biology-lab,classroom-u-shape,canteen-kiosk,bus-parking,tropical-garden,school-entrance,flag-ceremony,multipurpose-hall,first-aid-room,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash',
            'metadata.design_asset_id' => 'nullable|integer|exists:digital_map_designs,id',
            'metadata.design_rotation' => 'nullable|numeric|between:-360,360',
            'metadata.shape_rotation' => 'nullable|numeric|between:-360,360',
        ]);

        if (isset($validated['x'], $validated['y'], $validated['width'], $validated['height'])
            && ((float) $validated['x'] + (float) $validated['width'] > $canvasWidth + 0.0001
                || (float) $validated['y'] + (float) $validated['height'] > $canvasHeight + 0.0001)) {
            return response()->json(['message' => 'Objek harus berada di dalam bidang denah yang aktif.'], 422);
        }

        $designAssetId = data_get($validated, 'metadata.design_asset_id');
        if ($designAssetId && !$map->digitalDesigns()->whereKey($designAssetId)->exists()) {
            return response()->json(['message' => 'Desain unggahan tidak termasuk dalam denah ini.'], 422);
        }

        // Validasi Wall
        if ($validated['type'] === 'wall') {
            if (
                !isset($validated['points']) ||
                count($validated['points']) !== 2
            ) {
                return response()->json([
                    'message' => 'Wall harus memiliki tepat 2 titik.'
                ], 422);
            }

            foreach ($validated['points'] as $point) {
                if (!is_array($point) || count($point) !== 2) {
                    return response()->json([
                        'message' => 'Format titik Wall tidak valid.'
                    ], 422);
                }

                $x = (float) $point[0];
                $y = (float) $point[1];

                if (
                    $x < 0 || $x > $canvasWidth ||
                    $y < 0 || $y > $canvasHeight
                ) {
                    return response()->json([
                        'message' => 'Koordinat Wall berada di luar canvas.'
                    ], 422);
                }
            }
        }

        // Validasi Room harus milik map yang sedang dibuka
        $room = null;

        if (!empty($validated['room_id'])) {
            $room = $map->rooms()
                ->where('id', $validated['room_id'])
                ->first();

            if (!$room) {
                return response()->json([
                    'message' => 'Room tersebut bukan milik map ini.'
                ], 422);
            }
        }

        // Room digital wajib terhubung ke Room database
        if ($validated['type'] === 'room') {
            if (!$room) {
                return response()->json([
                    'message' => 'Room digital harus terhubung ke room database.'
                ], 422);
            }

            $alreadyExists = MapElement::where('map_id', $map->id)
                ->where('type', 'room')
                ->where('room_id', $room->id)
                ->exists();

            if ($alreadyExists) {
                return response()->json([
                    'message' => 'Room tersebut sudah memiliki geometry digital.'
                ], 422);
            }

            $validated['name'] = $room->name;

            // Lantai Room selalu mengikuti database Room
            $validated['floor'] = $room->floor;

            foreach (['x', 'y', 'width', 'height'] as $geometryField) {
                if (!array_key_exists($geometryField, $validated) || !is_numeric($validated[$geometryField])) {
                    return response()->json([
                        'message' => 'Posisi dan ukuran Room belum lengkap.'
                    ], 422);
                }
            }

            // Saat kotak Room pertama kali dibuat dari Digital Map, simpan
            // koordinatnya juga ke Room dan transformasikan Wall/fasilitas
            // yang sudah terikat agar kedua halaman memakai geometri sama.
            $syncResult = DB::transaction(function () use ($map, $room, $validated): array {
                $lockedRoom = Room::query()
                    ->where('map_id', $map->id)
                    ->whereKey($room->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $roomSync = app(RoomGeometrySynchronizer::class)->transform($lockedRoom, [
                    'x' => (float) $validated['x'] / 12.0,
                    'y' => (float) $validated['y'] / 7.0,
                    'width' => (float) $validated['width'] / 12.0,
                    'height' => (float) $validated['height'] / 7.0,
                ], $lockedRoom->floor);

                $element = $map->mapElements()->create($validated);

                $syncedElements = $map->mapElements()
                    ->where('room_id', $lockedRoom->id)
                    ->where('type', '!=', 'room')
                    ->orderBy('id')
                    ->get(['id', 'room_id', 'type', 'x', 'y', 'width', 'height', 'points', 'floor'])
                    ->map(fn (MapElement $syncedElement) => [
                        'id' => (int) $syncedElement->id,
                        'room_id' => (int) $syncedElement->room_id,
                        'type' => $syncedElement->type,
                        'x' => $syncedElement->x === null ? null : (float) $syncedElement->x,
                        'y' => $syncedElement->y === null ? null : (float) $syncedElement->y,
                        'width' => $syncedElement->width === null ? null : (float) $syncedElement->width,
                        'height' => $syncedElement->height === null ? null : (float) $syncedElement->height,
                        'points' => $syncedElement->points,
                        'floor' => $lockedRoom->floor ?: 'Lantai 1',
                    ])
                    ->values()
                    ->all();

                return [
                    'element' => $element->fresh()->load('room'),
                    'room_sync' => $roomSync,
                    'synced_elements' => $syncedElements,
                ];
            }, 3);

            return response()->json([
                'message' => 'Geometry Room berhasil disimpan dan disamakan dengan data Room.',
                'element' => $syncResult['element'],
                'room_sync' => $syncResult['room_sync'],
                'synced_elements' => $syncResult['synced_elements'],
            ]);
        }

        $element = $map->mapElements()->create($validated);

        return response()->json([
            'message' => 'Elemen digital berhasil disimpan.',
            'element' => $element->load('room'),
        ]);
    }

    /**
     * Update elemen digital.
     */
    public function update(
        Request $request,
        Map $map,
        MapElement $element
    ) {
        if ($element->map_id !== $map->id) {
            abort(404);
        }

        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];

        $validated = $request->validate([
            'type' => 'required|string|in:room,wall,door,area,corridor,stairs,facility,label',
            'room_id' => 'nullable|integer|exists:rooms,id',
            'floor' => 'required|string|in:Lantai 1,Lantai 2',
            'name' => 'nullable|string|max:255',

            'x' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasWidth],
            'y' => ['nullable', 'numeric', 'min:0', 'max:' . $canvasHeight],
            'width' => ['nullable', 'numeric', 'min:1', 'max:' . $canvasWidth],
            'height' => ['nullable', 'numeric', 'min:1', 'max:' . $canvasHeight],

            'points' => 'nullable|array',

            'rotation' => 'nullable|numeric',
            'fill' => 'nullable|string|max:255',
            'stroke' => 'nullable|string|max:255',
            'stroke_width' => 'nullable|numeric|min:0|max:50',
            'z_index' => 'nullable|integer',

            'metadata' => 'nullable|array',
            'metadata.design' => 'nullable|string|in:default,basketball,field,wc,padmasana,tugu,parking,garden,canteen,classroom,aula,laboratory,computer-lab,library,office,prayer-room,storage,clinic,meeting-room,music-room,badminton-court,volleyball-court,futsal-court,science-lab,language-lab,auditorium,security-post,canteen-kitchen,bicycle-parking,workshop,lobby,cooperative,reception,canteen-seating,science-storage,changing-room,playground,amphitheater,toilet-public,classroom-exam,canteen-counter,motorcycle-parking,garden-courtyard,reading-lounge,science-practical,school-gate,flag-field,staff-room,toilet-accessible,chemistry-lab,biology-lab,classroom-u-shape,canteen-kiosk,bus-parking,tropical-garden,school-entrance,flag-ceremony,multipurpose-hall,first-aid-room,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash,library-study,art-room,drama-room,teacher-meeting,toilet-stall,garden-pond,bike-shelter,bus-stop,basketball-training,ceremony-stage,prayer-wash',
            'metadata.design_asset_id' => 'nullable|integer|exists:digital_map_designs,id',
            'metadata.design_rotation' => 'nullable|numeric|between:-360,360',
            'metadata.shape_rotation' => 'nullable|numeric|between:-360,360',
        ]);

        if (isset($validated['x'], $validated['y'], $validated['width'], $validated['height'])
            && ((float) $validated['x'] + (float) $validated['width'] > $canvasWidth + 0.0001
                || (float) $validated['y'] + (float) $validated['height'] > $canvasHeight + 0.0001)) {
            return response()->json(['message' => 'Objek harus berada di dalam bidang denah yang aktif.'], 422);
        }

        $designAssetId = data_get($validated, 'metadata.design_asset_id');
        if ($designAssetId && !$map->digitalDesigns()->whereKey($designAssetId)->exists()) {
            return response()->json(['message' => 'Desain unggahan tidak termasuk dalam denah ini.'], 422);
        }

        // Riwayat opsional ikut disimpan oleh endpoint yang sama dengan geometri.
        // Ini menghindari request kedua setelah Undo/Redo untuk Wall, Area, dan elemen lain.
        $editorHistory = app(DigitalMapEditorHistoryStore::class)->validateOptional($request);

        // Drag/Undo/Redo satu Room menggunakan jalur cepat yang memang disediakan
        // RoomGeometrySynchronizer. Jalur ini melewati resolver seluruh denah dan
        // pemuatan ulang semua mirror; hanya relasi milik Room yang digeser yang
        // ditransformasikan. Jalur cepat tidak dipakai bila payload membawa riwayat DB.
        $fastRoomEdit = $request->boolean('editor_fast_save') && $editorHistory === null;

        // Pastikan Room yang dipilih milik map ini
        $room = null;

        if (!empty($validated['room_id'])) {
            $room = $map->rooms()
                ->where('id', $validated['room_id'])
                ->first();

            if (!$room) {
                return response()->json([
                    'message' => 'Room tersebut bukan milik map ini.'
                ], 422);
            }
        }

        if ($validated['type'] === 'room') {
            if (!$room) {
                return response()->json([
                    'message' => 'Room digital harus terhubung ke room database.'
                ], 422);
            }

            // Cegah dua geometry untuk satu Room dan jangan mengalihkan elemen
            // Room yang sudah ada ke record Room lain secara tidak sengaja.
            $alreadyExists = MapElement::where('map_id', $map->id)
                ->where('type', 'room')
                ->where('room_id', $room->id)
                ->where('id', '!=', $element->id)
                ->exists();

            if ($alreadyExists) {
                return response()->json([
                    'message' => 'Room tersebut sudah memiliki geometry digital.'
                ], 422);
            }

            if ((int) $element->room_id !== (int) $room->id) {
                return response()->json([
                    'message' => 'Geometry digital ini tidak terhubung ke Room yang dipilih.'
                ], 422);
            }

            foreach (['x', 'y', 'width', 'height'] as $geometryField) {
                if (!array_key_exists($geometryField, $validated) || !is_numeric($validated[$geometryField])) {
                    return response()->json([
                        'message' => 'Posisi dan ukuran Room belum lengkap.'
                    ], 422);
                }
            }

            // Digital Map memakai canvas yang dapat diperluas, sedangkan Room dan tabel
            // walls memakai koordinat normalized. Resize harus memperbarui sumber data
            // yang sama dengan halaman /rooms.
            $syncResult = DB::transaction(function () use ($map, $element, $room, $validated, $editorHistory, $fastRoomEdit): array {
                $lockedRoom = Room::query()
                    ->where('map_id', $map->id)
                    ->whereKey($room->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedElement = MapElement::query()
                    ->where('map_id', $map->id)
                    ->whereKey($element->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedElement->type !== 'room' || (int) $lockedElement->room_id !== (int) $lockedRoom->id) {
                    abort(409, 'Geometry Room berubah saat sedang disimpan. Muat ulang halaman lalu coba lagi.');
                }

                $roomSync = app(RoomGeometrySynchronizer::class)->transform($lockedRoom, [
                    'x' => (float) $validated['x'] / 12.0,
                    'y' => (float) $validated['y'] / 7.0,
                    'width' => (float) $validated['width'] / 12.0,
                    'height' => (float) $validated['height'] / 7.0,
                ], $lockedRoom->floor, $fastRoomEdit);

                // Pertahankan metadata desain/rotasi Room yang mungkin ikut
                // dikirim oleh toolbar desain Digital Map.
                $elementChanges = $validated;
                $elementChanges['room_id'] = $lockedRoom->id;
                $elementChanges['floor'] = $lockedRoom->floor ?: 'Lantai 1';
                $elementChanges['name'] = $lockedRoom->name;
                $lockedElement->forceFill($elementChanges)->save();

                $freshElement = $map->mapElements()
                    ->where('type', 'room')
                    ->where('room_id', $lockedRoom->id)
                    ->firstOrFail()
                    ->load('room');

                // Kembalikan mirror yang terikat pada Room ini agar tab pengunjung
                // yang terbuka dapat memperbarui badge/objek tanpa reload. Query ini
                // dibatasi pada satu Room; jalur fastRoomEdit tetap melewati resolver
                // dan sinkronisasi mirror seluruh denah.
                $syncedElements = $map->mapElements()
                    ->where('room_id', $lockedRoom->id)
                    ->where('type', '!=', 'room')
                    ->orderBy('id')
                    ->get(['id', 'room_id', 'type', 'x', 'y', 'width', 'height', 'points', 'floor'])
                    ->map(fn (MapElement $syncedElement) => [
                        'id' => (int) $syncedElement->id,
                        'room_id' => (int) $syncedElement->room_id,
                        'type' => $syncedElement->type,
                        'x' => $syncedElement->x === null ? null : (float) $syncedElement->x,
                        'y' => $syncedElement->y === null ? null : (float) $syncedElement->y,
                        'width' => $syncedElement->width === null ? null : (float) $syncedElement->width,
                        'height' => $syncedElement->height === null ? null : (float) $syncedElement->height,
                        'points' => $syncedElement->points,
                        'floor' => $lockedRoom->floor ?: 'Lantai 1',
                    ])
                    ->values()
                    ->all();

                $syncedAiWalls = Wall::query()
                    ->where('map_id', $map->id)
                    ->where('room_id', $lockedRoom->id)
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
                    'element' => $freshElement,
                    'room_sync' => $roomSync,
                    'synced_elements' => $syncedElements,
                    'synced_ai_walls' => $syncedAiWalls,
                    'editor_history_saved' => $editorHistorySaved,
                ];
            }, 3);

            return response()->json([
                'message' => 'Geometry Room dan Wall berhasil diperbarui.',
                'element' => $syncResult['element'],
                'room_sync' => $syncResult['room_sync'],
                'synced_elements' => $syncResult['synced_elements'],
                'synced_ai_walls' => $syncResult['synced_ai_walls'],
                'editor_history_saved' => $syncResult['editor_history_saved'],
            ]);
        }

        // AI-managed Wall adalah mirror dari tabel `walls`. Jika garis diedit
        // langsung di Digital Map, tulis balik koordinatnya agar tidak kembali
        // ke posisi lama saat sinkronisasi halaman berikutnya.
        $managedWall = $validated['type'] === 'wall'
            && in_array(data_get($element->metadata, 'ai_wall_managed'), [true, 1, '1'], true)
            ? Wall::query()
                ->where('map_id', $map->id)
                ->whereKey((int) data_get($element->metadata, 'ai_wall_id', 0))
                ->first()
            : null;

        if ($managedWall) {
            $points = $validated['points'] ?? null;
            if ($points !== null) {
                if (!is_array($points) || count($points) !== 2) {
                    return response()->json(['message' => 'Wall AI harus memiliki tepat 2 titik.'], 422);
                }

                foreach ($points as $point) {
                    if (!is_array($point) || count($point) !== 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                        return response()->json(['message' => 'Format titik Wall AI tidak valid.'], 422);
                    }
                    if ((float) $point[0] < 0 || (float) $point[0] > $canvasWidth || (float) $point[1] < 0 || (float) $point[1] > $canvasHeight) {
                        return response()->json(['message' => 'Koordinat Wall AI berada di luar canvas.'], 422);
                    }
                }
            }

            DB::transaction(function () use ($element, $validated, $managedWall, $map, $points, $editorHistory): void {
                $element->update($validated);
                $wallChanges = [];
                if ($points !== null) {
                    $wallChanges += [
                        'x1' => round((float) $points[0][0] / 12.0, 4),
                        'y1' => round((float) $points[0][1] / 7.0, 4),
                        'x2' => round((float) $points[1][0] / 12.0, 4),
                        'y2' => round((float) $points[1][1] / 7.0, 4),
                    ];
                }
                if (array_key_exists('room_id', $validated)) {
                    $wallChanges['room_id'] = $validated['room_id'];
                }
                if ($wallChanges !== []) {
                    $managedWall->forceFill($wallChanges)->save();
                }
                app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);
                if ($editorHistory !== null) {
                    $saved = app(DigitalMapEditorHistoryStore::class)->persist($map, (int) auth()->id(), $editorHistory);
                    if (!$saved) throw new \RuntimeException('Riwayat Undo/Redo tidak tersedia; perubahan elemen dibatalkan.');
                }
            }, 3);
        } else {
            DB::transaction(function () use ($element, $validated, $map, $editorHistory): void {
                $element->update($validated);
                if ($editorHistory !== null) {
                    $saved = app(DigitalMapEditorHistoryStore::class)->persist($map, (int) auth()->id(), $editorHistory);
                    if (!$saved) throw new \RuntimeException('Riwayat Undo/Redo tidak tersedia; perubahan elemen dibatalkan.');
                }
            }, 3);
        }

        return response()->json([
            'message' => 'Elemen digital berhasil diperbarui.',
            'element' => $element->fresh()->load('room'),
            'editor_history_saved' => $editorHistory !== null,
        ]);
    }

    /**
     * Hapus elemen digital.
     */
    public function destroy(
        Map $map,
        MapElement $element
    ) {
        if ($element->map_id !== $map->id) {
            abort(404);
        }

        $element->delete();

        return response()->json([
            'message' => 'Elemen digital berhasil dihapus.',
        ]);
    }
}
