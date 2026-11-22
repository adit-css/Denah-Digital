<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Door;
use App\Models\Opening;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\RoomAuxiliaryElementBinder;
use App\Support\RoomGeometrySynchronizer;
use App\Support\RoomWallOwnershipResolver;
use App\Support\RoomWallVisualDeduplicator;

class DigitalMapController extends Controller
{
    public function index(Map $map)
    {
        // Halaman pengunjung menggunakan Map aktif; tampilkan identitasnya di
        // editor agar admin mudah melihat bila sedang mengedit Map yang berbeda.
        $visitorActiveMap = Map::query()
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'name']);

        // Pastikan elemen visual lama sudah memiliki pemilik Room yang unik
        // sebelum SVG dirender. Tanpa ini, drag pertama tidak menemukan objek
        // yang belum memiliki room_id dan baru terlihat mengikuti setelah reload.
        app(RoomAuxiliaryElementBinder::class)->bindForMap($map);

        // Ikat Wall lama yang belum punya pemilik hanya jika seluruh segmen
        // cocok secara geometri dengan tepat satu Room. Wall bersama tetap umum.
        $bindingRooms = $map->rooms()->orderBy('id')->get();
        $wallOwnership = app(RoomWallOwnershipResolver::class);
        $map->mapElements()
            ->where('type', 'wall')
            ->orderBy('id')
            ->get()
            ->each(function ($wallElement) use ($bindingRooms, $wallOwnership, $map): void {
                // Hanya segmen garis dua titik. Polygon/bentuk area tidak
                // boleh ditebak pemiliknya dari dua titik pertama saja.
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

        // Repair Room bounds left behind by older Digital Map resize requests.
        // Geometry on the Rooms page is the source of truth.
        app(RoomGeometrySynchronizer::class)->alignDigitalRoomElementsToRooms($map);

        // Keep saved AI Wall lines in exact parity with the `walls` table used
        // by the Rooms editor. Manual/unmanaged lines are not changed.
        app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        // Tampilkan semua room tanpa memisahkan Lantai 1 dan Lantai 2.
        $rooms = $map->rooms()
            ->orderBy('id')
            ->get();

        // Tampilkan seluruh elemen digital pada denah.
        $elements = app(RoomWallVisualDeduplicator::class)->forRendering(
            $map->mapElements()
                ->with('room')
                ->orderBy('z_index')
                ->orderBy('id')
                ->get()
        );

        // Ambil data pintu/opening dari tabel openings untuk ditampilkan di SVG.
        $openings = Opening::where('map_id', $map->id)
            ->with('room')
            ->orderBy('id')
            ->get();

        // Door lama disimpan pada tabel doors yang terpisah dari openings.
        $doors = Door::where('map_id', $map->id)
            ->with('room')
            ->orderBy('id')
            ->get();

        // Room-owned canonical Wall geometry is used by the Opening editor to
        // snap a dragged door to the nearest side and update its wall_id.
        $openingEditorWalls = $map->walls()
            ->whereNotNull('room_id')
            ->orderBy('id')
            ->get(['id', 'room_id', 'x1', 'y1', 'x2', 'y2', 'side'])
            ->map(fn ($wall) => [
                'id' => (int) $wall->id,
                'room_id' => (int) $wall->room_id,
                'x1' => (float) $wall->x1,
                'y1' => (float) $wall->y1,
                'x2' => (float) $wall->x2,
                'y2' => (float) $wall->y2,
                'side' => (string) ($wall->side ?: 'custom'),
            ])
            ->values();

        $digitalDesigns = $map->digitalDesigns()
            ->orderBy('name')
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

        return view('admin.digital-map.index', compact(
            'map',
            'visitorActiveMap',
            'rooms',
            'legacyRooms',
            'elements',
            'openings',
            'doors',
            'openingEditorWalls',
            'digitalDesigns',
            'floors'
        ));
    }
}
