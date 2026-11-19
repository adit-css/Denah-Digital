<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use App\Support\RoomGeometrySynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function index(Map $map)
    {
        $rooms = $map->rooms()->latest()->get();

        // Semua room tetap dikirim untuk kotak biru di map.
        $mapRooms = $rooms;
        $facilityOptions = [
            'AC', 'Kipas Angin', 'Wi-Fi', 'Komputer', 'Laptop', 'Printer',
            'Proyektor', 'Layar Proyektor', 'Papan Tulis', 'Meja', 'Kursi',
            'Meja Siswa', 'Kursi Siswa', 'Meja Guru', 'Kursi Guru', 'Lemari',
            'Rak Buku', 'Rak Barang', 'Etalase', 'Speaker', 'Mikrofon', 'TV/Monitor',
            'Meja Praktikum', 'Peralatan Laboratorium', 'Mikroskop', 'Wastafel',
            'Toilet', 'Tempat Tidur Periksa', 'Lemari Obat', 'Kotak P3K',
            'CCTV', 'Tempat Sampah', 'Peralatan Olahraga', 'Ring Basket',
            'Tiang Bendera', 'Pengeras Suara', 'Marka Parkir', 'Rambu Parkir',
            'Jam Dinding', 'Stop Kontak', 'Dispenser', 'Lemari Es', 'Headset',
            'Papan Pengumuman', 'Rak Sepatu', 'Tempat Cuci Tangan', 'Panggung',
        ];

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
            'width' => 'nullable|numeric|min:0.01|max:100',
            'height' => 'nullable|numeric|min:0.01|max:100',

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $validated['facilities'] = $this->normalizeFacilities(
            $validated['facilities_text'] ?? '',
            $validated['facility_options'] ?? []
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
            'width' => 'required|numeric|min:0.01|max:100',
            'height' => 'required|numeric|min:0.01|max:100',

            'description' => 'nullable|string|max:5000',
            'facilities_text' => 'nullable|string|max:4000',
            'facility_options' => 'sometimes|array|max:30',
            'facility_options.*' => 'string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_photo' => 'sometimes|boolean',
        ]);

        $oldPhotoPath = $room->photo_path;

        if ($request->has('facilities_text') || $request->has('facility_options')) {
            $validated['facilities'] = $this->normalizeFacilities(
                $validated['facilities_text'] ?? '',
                $validated['facility_options'] ?? []
            );
        }
        unset($validated['facilities_text'], $validated['facility_options'], $validated['remove_photo']);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('room-photos', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $validated['photo_path'] = null;
        }
        unset($validated['photo']);

        $newGeometry = [
            'x' => $validated['x'],
            'y' => $validated['y'],
            'width' => $validated['width'],
            'height' => $validated['height'],
        ];
        unset($validated['x'], $validated['y'], $validated['width'], $validated['height']);

        DB::transaction(function () use ($room, $newGeometry, $validated): void {
            app(RoomGeometrySynchronizer::class)->transform($room, $newGeometry);
            $room->fill($validated)->save();
        }, 3);

        if ($oldPhotoPath && $oldPhotoPath !== $room->photo_path) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with('success', "Ruangan {$room->name} berhasil diperbarui.");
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
    private function normalizeFacilities(?string $input, array $selectedOptions = []): array
    {
        $fromText = preg_split('/[\r\n,;]+/', (string) $input) ?: [];

        return collect([...$selectedOptions, ...$fromText])
            ->filter(fn ($facility) => is_string($facility))
            ->map(fn ($facility) => trim($facility))
            ->filter()
            ->map(fn ($facility) => mb_substr($facility, 0, 80))
            ->unique(fn ($facility) => mb_strtolower($facility, 'UTF-8'))
            ->take(30)
            ->values()
            ->all();
    }
}
