<?php

namespace App\Http\Controllers;

use App\Support\DigitalMapCanvasSettings;
use App\Support\DigitalMapRoomMirrorResolver;

use App\Models\Map;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\RoomGeometrySynchronizer;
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

        // Room MapElement lama mungkin pernah diubah tanpa memperbarui tabel
        // rooms. Jadikan geometri halaman /rooms sebagai sumber utama.
        app(RoomGeometrySynchronizer::class)->alignDigitalRoomElementsToRooms($map);

        // Repair the Digital Map copies from the same Wall records used by
        // /admin/maps/{map}/rooms. Only AI-managed mirrors are touched.
        app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        $rooms = $map->rooms()
            ->orderBy('name')
            ->get();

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

        $canvasDimensions = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = $canvasDimensions['width'];
        $canvasHeight = $canvasDimensions['height'];

        // Room legacy hanya disembunyikan jika mirror digital benar-benar
        // berada pada geometri Room tersebut. ID relasi saja tidak cukup.
        $digitalRoomIds = DigitalMapRoomMirrorResolver::matchingRoomIds(
            $rooms,
            $elements
        );
        $legacyRooms = $rooms->whereNotIn('id', $digitalRoomIds)->values();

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
            'digitalDesigns',
            'canvasWidth',
            'canvasHeight'
        ));
    }
}
