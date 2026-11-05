<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Door;
use App\Models\Opening;

class DigitalMapController extends Controller
{
    public function index(Map $map)
    {
        // Tampilkan semua room tanpa memisahkan Lantai 1 dan Lantai 2.
        $rooms = $map->rooms()
            ->orderBy('id')
            ->get();

        // Tampilkan seluruh elemen digital pada denah.
        $elements = $map->mapElements()
            ->with('room')
            ->orderBy('z_index')
            ->orderBy('id')
            ->get();

        // Ambil data pintu/opening dari tabel openings untuk ditampilkan di SVG.
        $openings = Opening::where('map_id', $map->id)
            ->orderBy('id')
            ->get();

        // Door lama disimpan pada tabel doors yang terpisah dari openings.
        $doors = Door::where('map_id', $map->id)
            ->orderBy('id')
            ->get();

        // Room yang sudah memiliki geometry digital tidak perlu digambar
        // lagi sebagai legacy room.
        $digitalRoomIds = $elements
            ->where('type', 'room')
            ->whereNotNull('room_id')
            ->pluck('room_id')
            ->toArray();

        $legacyRooms = $rooms->whereNotIn('id', $digitalRoomIds);

        return view('admin.digital-map.index', compact(
            'map',
            'rooms',
            'legacyRooms',
            'elements',
            'openings',
            'doors'
        ));
    }
}
