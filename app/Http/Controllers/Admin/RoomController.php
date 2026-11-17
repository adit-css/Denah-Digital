<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    public function index(Map $map)
    {
        $rooms = $map->rooms()->latest()->get();

        // Semua room tetap dikirim untuk kotak biru di map
        $mapRooms = $rooms;

        return view('admin.rooms.index', compact('map', 'rooms', 'mapRooms'));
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
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $validated['facilities'] = $this->normalizeFacilities($validated['facilities_text'] ?? '');
        unset($validated['facilities_text']);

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
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_photo' => 'sometimes|boolean',
        ]);

        $oldPhotoPath = $room->photo_path;

        if ($request->has('facilities_text')) {
            $validated['facilities'] = $this->normalizeFacilities($validated['facilities_text'] ?? '');
        }
        unset($validated['facilities_text'], $validated['remove_photo']);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('room-photos', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $validated['photo_path'] = null;
        }
        unset($validated['photo']);

        $room->update($validated);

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
