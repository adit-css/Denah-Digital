<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use Illuminate\Http\Request;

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

            'description' => 'nullable|string',
        ]);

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

            'description' => 'nullable|string',
        ]);

        $room->update($validated);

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

        $room->delete();

        return redirect()
            ->route('admin.maps.rooms.index', $map)
            ->with(
                'success',
                "Ruangan {$roomName} berhasil dihapus."
            );
    }
}
