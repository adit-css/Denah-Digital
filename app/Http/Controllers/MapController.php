<?php

namespace App\Http\Controllers;

use App\Models\Map;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\RoomAuxiliaryElementBinder;
use App\Support\RoomGeometrySynchronizer;
use App\Support\RoomWallOwnershipResolver;
use App\Support\RoomWallVisualDeduplicator;

class MapController extends Controller
{
    public function index()
    {
        $map = Map::query()
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->firstOrFail();

        // Halaman pengunjung harus menyiapkan data geometri dengan aturan yang
        // sama seperti editor admin. Jika binder/penyelarasan hanya dijalankan
        // di editor, desain yang belum punya room_id atau masih menyimpan offset
        // lama akan terlihat berbeda pada halaman publik.
        app(RoomAuxiliaryElementBinder::class)->bindForMap($map);

        $rooms = $map->rooms()->orderBy('name')->get();
        $bindingRooms = $rooms->sortBy('id')->values();
        $wallOwnership = app(RoomWallOwnershipResolver::class);
        $map->mapElements()
            ->where('type', 'wall')
            ->orderBy('id')
            ->get()
            ->each(function ($wallElement) use ($bindingRooms, $wallOwnership, $map): void {
                // Hanya garis dua titik yang dapat diikat otomatis. Polygon
                // dekoratif/area tidak ditebak pemiliknya dari dua titik.
                if (!is_array($wallElement->points) || count($wallElement->points) !== 2) {
                    return;
                }

                $owner = $wallOwnership->resolveMapElementOwner($wallElement, $map, $bindingRooms);
                if ($owner && ((int) ($wallElement->room_id ?? 0) !== (int) $owner->id
                    || (string) $wallElement->floor !== (string) ($owner->floor ?: 'Lantai 1'))) {
                    $wallElement->forceFill([
                        'room_id' => $owner->id,
                        'floor' => $owner->floor ?: 'Lantai 1',
                    ])->save();
                }
            });

        $geometrySynchronizer = app(RoomGeometrySynchronizer::class);
        // Tabel rooms menjadi sumber geometri utama untuk kotak Room.
        $geometrySynchronizer->alignDigitalRoomElementsToRooms($map);
        // Artwork lapangan adalah MapElement terpisah; selaraskan bounds-nya
        // pada halaman publik sama seperti yang dilakukan editor admin.
        $geometrySynchronizer->alignRoomArtworkToRooms($map);

        // Repair the Digital Map copies from the same Wall records used by
        // /admin/maps/{map}/rooms. Only AI-managed mirrors are touched.
        app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        // Tampilkan geometri Room yang benar-benar terhubung ke Room pada map aktif.
        // Elemen Room yatim disembunyikan, tetapi tidak dihapus dari database.
        $elements = app(RoomWallVisualDeduplicator::class)->forRendering(
            $map->mapElements()
                ->with('room')
                ->where(function ($query) use ($map) {
                    $query->where('type', '!=', 'room')
                        ->orWhereHas('room', function ($roomQuery) use ($map) {
                            $roomQuery->where('map_id', $map->id);
                        });
                })
                ->orderBy('z_index')
                ->orderBy('id')
                ->get()
        );
        $roomsById = $rooms->keyBy('id');
        $elements->each(function ($element) use ($roomsById): void {
            if ($element->type !== 'room' || !$element->room_id) {
                return;
            }

            $canonicalRoom = $roomsById->get((int) $element->room_id);
            if ($canonicalRoom) {
                $element->setAttribute('name', (string) $canonicalRoom->name);
            }
        });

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
            // Floor Wall terikat selalu mengikuti floor Room pemiliknya.
            ->merge($elements->map(fn ($element) => $element->room?->floor ?? $element->floor))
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
