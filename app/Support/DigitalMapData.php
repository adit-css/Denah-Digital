<?php

namespace App\Support;

use App\Models\Map;
use Illuminate\Support\Collection;

/**
 * Sumber data tunggal untuk Editor Digital Map dan halaman pengunjung.
 * Kedua halaman membaca geometri, Room, Opening, dan Door dari record yang sama.
 */
class DigitalMapData
{
    /**
     * @return array{
     *   rooms: Collection,
     *   legacyRooms: Collection,
     *   elements: Collection,
     *   openings: Collection,
     *   doors: Collection,
     *   floors: Collection
     * }
     */
    public static function forMap(Map $map): array
    {
        $rooms = $map->rooms()
            ->orderBy('id')
            ->get();

        // Room geometry harus tetap terhubung ke Room pada map yang sama.
        // Elemen non-Room (wall, area, facility, dan lainnya) tidak memerlukan room_id.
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

        $digitalRoomIds = $elements
            ->where('type', 'room')
            ->whereNotNull('room_id')
            ->pluck('room_id')
            ->all();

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

        return compact('rooms', 'legacyRooms', 'elements', 'openings', 'doors', 'floors');
    }
}
