<?php

namespace App\Http\Controllers\Admin;

use App\Support\DigitalMapCanvasSettings;
use App\Support\RoomIdentityFields;
use App\Support\DigitalMapRoomMirrorResolver;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use App\Models\Door;
use App\Models\Opening;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\RoomAuxiliaryElementBinder;
use App\Support\RoomGeometrySynchronizer;
use App\Support\RoomWallOwnershipResolver;
use App\Support\RoomWallVisualDeduplicator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        // Identitas yang tersedia pada satu Room harus menjadi kolom bersama
        // pada seluruh Room sebelum daftar/panel editor dibangun.
        $identityService = app(RoomIdentityFields::class);
        $sharedRoomIdentityFields = $identityService->keysForMap($map);
        $identityService->propagateFieldsToAllRooms($map, $sharedRoomIdentityFields);

        // Tampilkan semua room tanpa memisahkan Lantai 1 dan Lantai 2.
        $rooms = $map->rooms()
            ->orderBy('id')
            ->get();

        // Data Room untuk panel informasi serta editor massal di Digital Map.
        // Key berbentuk string agar dapat diakses stabil dari JavaScript.

        $roomInfo = $rooms->mapWithKeys(function (Room $room): array {
            $facilities = is_array($room->facilities) ? $room->facilities : [];

            return [(string) $room->id => [
                'id' => (int) $room->id,
                'name' => (string) $room->name,
                'code' => $room->code,
                'x' => (float) ($room->x ?? 0),
                'y' => (float) ($room->y ?? 0),
                'width' => (float) ($room->width ?? 0),
                'height' => (float) ($room->height ?? 0),
                'floor' => $room->floor ?: 'Lantai 1',
                'function' => $room->function,
                'capacity' => $room->capacity,
                'custom_fields' => is_array($room->custom_fields) ? $room->custom_fields : [],
                'description' => $room->description,
                'facilities_text' => implode("\n", array_filter(
                    $facilities,
                    fn ($item) => is_scalar($item) && trim((string) $item) !== ''
                )),
                'requires_door' => $room->requires_door === null
                    ? preg_match('/lapangan|parkir|taman|halaman|area luar|gerbang|tugu|upacara|sepeda|padmasana|basket|futsal|voli/i', (string) ($room->name . ' ' . $room->function)) !== 1
                    : (bool) $room->requires_door,
            ]];
        })->all();

        // Riwayat Undo/Redo dibaca dari database jika migration sudah tersedia.
        // Jika tabel belum ada, halaman tetap dapat dibuka dan tombol riwayat
        // akan dinonaktifkan oleh editor tanpa menggagalkan render Blade.
        $digitalHistoryAvailable = auth()->check() && Schema::hasTable('digital_map_editor_states');
        $digitalHistoryState = ['entries' => [], 'index' => -1];
        if ($digitalHistoryAvailable) {
            $storedHistory = DB::table('digital_map_editor_states')
                ->where('map_id', $map->id)
                ->where('user_id', auth()->id())
                ->first(['history_entries', 'history_index']);

            if ($storedHistory) {
                $decodedEntries = json_decode((string) ($storedHistory->history_entries ?? '[]'), true);
                $entries = is_array($decodedEntries)
                    ? array_values(array_filter($decodedEntries, 'is_array'))
                    : [];
                $index = (int) ($storedHistory->history_index ?? -1);
                $digitalHistoryState = [
                    'entries' => array_slice($entries, 0, 50),
                    'index' => max(-1, min($index, count($entries) - 1)),
                ];
            }
        }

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

        $canvasDimensions = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = $canvasDimensions['width'];
        $canvasHeight = $canvasDimensions['height'];

        // Jangan sembunyikan Room hanya karena ada MapElement dengan room_id.
        // Mirror dianggap valid hanya jika ukuran dan pusat geometri digital
        // cocok dengan posisi Room kanonis; mirror yang yatim/salah posisi
        // harus membiarkan Room lama tampil sebagai fallback.
        $digitalRoomIds = DigitalMapRoomMirrorResolver::matchingRoomIds(
            $rooms,
            $elements
        );
        $legacyRooms = $rooms->whereNotIn('id', $digitalRoomIds)->values();

        $floors = collect()
            ->merge($rooms->pluck('floor'))
            // Floor Wall terikat selalu mengikuti floor Room pemiliknya.
            ->merge($elements->map(fn ($element) => $element->room?->floor ?? data_get($element->metadata, 'floor') ?? $element->floor))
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
            'roomInfo',
            'sharedRoomIdentityFields',
            'digitalHistoryState',
            'digitalHistoryAvailable',
            'legacyRooms',
            'elements',
            'openings',
            'doors',
            'openingEditorWalls',
            'digitalDesigns',
            'canvasWidth',
            'canvasHeight',
            'floors'
        ));
    }

    /** Persist the current Undo/Redo stack after a confirmed geometry save. */
    public function updateHistory(Request $request, Map $map): JsonResponse
    {
        abort_unless(auth()->check(), 403);

        if (!Schema::hasTable('digital_map_editor_states')) {
            return response()->json([
                'success' => false,
                'message' => 'Tabel riwayat editor belum tersedia. Jalankan migration terlebih dahulu.',
            ], 503);
        }

        $validated = $request->validate([
            'entries' => ['required', 'array', 'max:50'],
            'entries.*' => ['required', 'array'],
            'index' => ['required', 'integer', 'min:-1'],
        ]);

        $entries = array_values($validated['entries']);
        $index = (int) $validated['index'];
        if ($index >= count($entries)) {
            return response()->json([
                'success' => false,
                'message' => 'Posisi riwayat Undo/Redo tidak valid.',
            ], 422);
        }

        $now = now();
        DB::table('digital_map_editor_states')->updateOrInsert(
            ['map_id' => $map->id, 'user_id' => auth()->id()],
            [
                'history_entries' => json_encode($entries, JSON_THROW_ON_ERROR),
                'history_index' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat editor tersimpan.',
            'index' => $index,
            'count' => count($entries),
        ]);
    }
}
