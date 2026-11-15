<?php

namespace App\Http\Controllers;

use App\Models\Map;

class MapController extends Controller
{
    public function index()
    {
        $map = Map::where('is_active', true)->firstOrFail();

        $rooms = $map->rooms()
            ->orderBy('name')
            ->get();

        // Tampilkan geometri Room yang benar-benar terhubung ke Room pada map aktif.
        // Elemen Room yatim disembunyikan, tetapi tidak dihapus dari database.
        $elements = $map->mapElements()
            ->with('room')
            ->where(function ($query) use ($map) {
                $query->where('type', '!=', 'room')
                    ->orWhereHas('room', function ($roomQuery) use ($map) {
                        $roomQuery->where('map_id', $map->id);
                    });
            })
            ->orderBy('z_index')
            ->orderBy('id')
            ->get();

        $openings = $map->openings()
            ->with('room')
            ->orderBy('id')
            ->get();

        $doors = $map->doors()
            ->with('room')
            ->orderBy('id')
            ->get();

        $digitalDesigns = $map->digitalDesigns()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $digitalRoomIds = $elements
            ->where('type', 'room')
            ->whereNotNull('room_id')
            ->pluck('room_id');

        $legacyRooms = $rooms->whereNotIn('id', $digitalRoomIds);

        $floors = collect()
            ->merge($rooms->pluck('floor'))
            ->merge($elements->pluck('floor'))
            ->merge($openings->map(fn ($opening) => $opening->room?->floor))
            ->merge($doors->map(fn ($door) => $door->room?->floor))
            ->filter(fn ($floor) => is_string($floor) && trim($floor) !== '')
            ->push('Lantai 1')
            ->unique()
            ->sort()
            ->values();

        return view('welcome', compact(
            'map',
            'rooms',
            'legacyRooms',
            'elements',
            'openings',
            'doors',
            'floors',
            'digitalDesigns'
        ));
    }
}
