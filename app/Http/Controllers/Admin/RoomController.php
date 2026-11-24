<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use App\Models\MapElement;
use App\Models\Wall;
use App\Support\RoomGeometrySynchronizer;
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
        $rooms = $map->rooms()->latest()->get();

        // Semua room tetap dikirim untuk kotak biru di map.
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

        return view('admin.rooms.index', compact('map', 'rooms', 'mapRooms', 'facilityOptions'));
    }

    public function store(Request $request, Map $map)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:100',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',

            // Posisi boleh kosong ketika pertama dibuat
            'x' => 'nullable|numeric|min:0|max:100',
            'y' => 'nullable|numeric|min:0|max:100',
            'width' => 'nullable|numeric|min:0|max:100',
            'height' => 'nullable|numeric|min:0|max:100',

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $submittedFacilities = array_merge(
            preg_split('/[\r\n,;]+/', (string) ($validated['facilities_text'] ?? '')) ?: [],
            $validated['facility_options'] ?? []
        );
        $validated['facilities'] = $this->normalizeFacilities(implode("\n", $submittedFacilities));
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

        $map->rooms()->create($validated);

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function update(Request $request, Map $map, Room $room)
    {
        // Pastikan room memang milik map tersebut
        if ($room->map_id !== $map->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:100',
            'function' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',

            'x' => 'required|numeric|min:0|max:100',
            'y' => 'required|numeric|min:0|max:100',
            'width' => 'required|numeric|min:0|max:100',
            'height' => 'required|numeric|min:0|max:100',

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_photo' => 'sometimes|boolean',
        ]);

        $oldPhotoPath = $room->photo_path;
        $editorHistory = app(\App\Support\DigitalMapEditorHistoryStore::class)
            ->validateOptional($request);
        // Drag/Undo/Redo dari Digital Map memakai fast path. Binding relasi sudah
        // dilakukan ketika halaman editor dibuka; fast path tetap mentransformasi
        // semua elemen terikat dan mengembalikan geometri final dari server.
        $fastEditorSave = $request->boolean('editor_fast_save');

        if ($request->has('facilities_text') || $request->has('facility_options')) {
            $submittedFacilities = array_merge(
                preg_split('/[\r\n,;]+/', (string) ($validated['facilities_text'] ?? '')) ?: [],
                $validated['facility_options'] ?? []
            );
            $validated['facilities'] = $this->normalizeFacilities(implode("\n", $submittedFacilities));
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
        $syncResult = DB::transaction(function () use ($map, $room, &$validated, $editorHistory, $fastEditorSave): array {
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
                $fastEditorSave
            );

            // Synchronizer sudah mengubah geometri/floor. Simpan juga informasi
            // Room (nama, kode, fasilitas, foto, deskripsi) dalam transaksi sama.
            $lockedRoom->fill($validated)->save();
            $freshRoom = $lockedRoom->fresh();

            // `rooms.name` is the canonical label shown on the Digital Map.
            // Keep the saved room MapElement copy in sync so fallback labels
            // and edit tools never show the old code/name after a rename.
            $lockedRoom->mapElements()
                ->where('type', 'room')
                ->update([
                    'name' => $freshRoom->name,
                    'floor' => $freshRoom->floor ?: 'Lantai 1',
                    'updated_at' => now(),
                ]);

            if ($editorHistory !== null) {
                app(\App\Support\DigitalMapEditorHistoryStore::class)->persist(
                    $map,
                    (int) auth()->id(),
                    $editorHistory
                );
            }

            $roomElement = $map->mapElements()
                ->where('type', 'room')
                ->where('room_id', $freshRoom->id)
                ->first();

            // AI Wall disimpan di tabel walls, terpisah dari map_elements.
            // Kirim kembali titik final agar preview pada halaman Rooms dapat
            // mengoreksi koordinat lokal tanpa memuat ulang halaman.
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

            // Kirim bounds akhir dan penanda artwork yang memenuhi seluruh Room.
            // Tanpa penanda ini browser hanya menerapkan delta Room ke desain lama,
            // sehingga offset lama pada Lapangan Basket/Upacara tetap terbawa.
            $syncedElements = $map->mapElements()
                ->where('room_id', $freshRoom->id)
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
                    'floor' => $freshRoom->floor ?: 'Lantai 1',
                ])
                ->values()
                ->all();

            return [
                'room' => $freshRoom,
                'room_sync' => $roomSync,
                'room_element' => $roomElement,
                'synced_elements' => $syncedElements,
                'synced_ai_walls' => $syncedAiWalls,
            ];
        }, 3);

        $room = $syncResult['room'];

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
                'editorHistorySaved' => $editorHistory !== null,
            ]);
        }

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', $message);
    }

    public function destroy(Map $map, Room $room)
    {
        if ($room->map_id !== $map->id) {
            abort(404);
        }

        $roomName = $room->name;
        $photoPath = $room->photo_path;

        $room->delete();

        if ($photoPath) {
            Storage::disk('public')->delete($photoPath);
        }

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with(
                'success',
                "Ruangan {$roomName} berhasil dihapus."
            );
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
