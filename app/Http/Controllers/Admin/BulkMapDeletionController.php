<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use App\Support\DigitalMapEditorHistoryStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;

class BulkMapDeletionController extends Controller
{
    private const UNDO_TTL_MINUTES = 30;

    /**
     * Hapus beberapa record yang dipilih pada satu denah.
     * Snapshot disimpan sementara agar penghapusan bisa di-undo.
     */
    public function destroy(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.type' => ['required', 'string', 'in:room,wall,opening,door,map_element'],
            'items.*.id' => ['required', 'integer', 'min:1'],
        ]);
        $editorHistory = app(DigitalMapEditorHistoryStore::class)->validateOptional($request);
        $undoToken = Str::random(48);
        if ($editorHistory !== null) {
            $historyIndex = (int) $editorHistory['index'];
            if ($historyIndex < 0 || !isset($editorHistory['entries'][$historyIndex])
                || ($editorHistory['entries'][$historyIndex]['kind'] ?? null) !== 'bulk-delete') {
                throw ValidationException::withMessages([
                    'editor_history' => ['Entri riwayat penghapusan tidak cocok dengan operasi ini.'],
                ]);
            }
            $editorHistory['entries'][$historyIndex]['undoToken'] = $undoToken;
            $editorHistory['entries'][$historyIndex]['undone'] = false;
        }

        $items = collect($validated['items'])
            ->unique(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values();

        $modelByType = [
            'room' => Room::class,
            'wall' => Wall::class,
            'opening' => Opening::class,
            'door' => Door::class,
            'map_element' => MapElement::class,
        ];

        $deleted = array_fill_keys(array_keys($modelByType), 0);
        $snapshot = [];

        DB::transaction(function () use ($map, $items, $modelByType, &$deleted, &$snapshot, $editorHistory, $request): void {
            // Ambil SEMUA snapshot sebelum menghapus satu record pun. Ini penting
            // karena FK nullOnDelete dapat mengubah foreign key pada record lain.
            foreach ($items->groupBy('type') as $type => $group) {
                $ids = $group->pluck('id')->map(fn ($id) => (int) $id)->unique()->values();
                $model = $modelByType[$type];
                $records = $model::query()
                    ->where('map_id', $map->id)
                    ->whereIn('id', $ids)
                    ->lockForUpdate()
                    ->get();

                if ($records->count() !== $ids->count()) {
                    throw ValidationException::withMessages([
                        'items' => ["Sebagian {$type} tidak ditemukan pada denah ini. Muat ulang halaman lalu coba lagi."],
                    ]);
                }

                $snapshot[$type] = $records->map(fn ($record) => $record->getAttributes())->all();
            }

            // FK room_id pada elemen terkait memakai nullOnDelete. Simpan
            // relasinya agar Undo penghapusan Room mengembalikan tautan Room
            // ke Wall, Door, Opening, dan elemen Digital Map yang masih ada.
            // A saved Digital Room is selected as a MapElement in the SVG,
            // while a legacy Room is selected from the rooms table. Treat both
            // representations as the same logical Room for deletion.
            $digitalRoomIds = collect($snapshot['map_element'] ?? [])
                ->filter(fn (array $attributes): bool => ($attributes['type'] ?? null) === 'room')
                ->pluck('room_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values();
            if ($digitalRoomIds->isNotEmpty()) {
                $digitalRoomRecords = Room::query()
                    ->where('map_id', $map->id)
                    ->whereIn('id', $digitalRoomIds)
                    ->lockForUpdate()
                    ->get();
                $snapshot['room'] = collect($snapshot['room'] ?? [])
                    ->concat($digitalRoomRecords->map(fn (Room $record) => $record->getAttributes()))
                    ->unique(fn (array $row) => (int) ($row['id'] ?? 0))
                    ->values()
                    ->all();
            }

            $deletedRoomIds = collect($snapshot['room'] ?? [])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values();

            // Menghapus Room dari toolbar juga menghapus seluruh geometry yang
            // dimilikinya. Snapshot tiap artefak ikut disimpan agar Undo dapat
            // mengembalikan desain, Wall, Door, Opening, dan relasi persisnya.
            if ($deletedRoomIds->isNotEmpty()) {
                $roomWallRecords = Wall::query()
                    ->where('map_id', $map->id)
                    ->whereIn('room_id', $deletedRoomIds)
                    ->lockForUpdate()->get();
                $roomWallIds = $roomWallRecords->pluck('id')->map(fn ($id) => (int) $id)->values();

                $extraRecords = [
                    'wall' => $roomWallRecords->map(fn (Wall $record) => $record->getAttributes())->all(),
                    'door' => Door::query()->where('map_id', $map->id)->whereIn('room_id', $deletedRoomIds)->lockForUpdate()->get()->map(fn (Door $record) => $record->getAttributes())->all(),
                    'map_element' => MapElement::query()->where('map_id', $map->id)->whereIn('room_id', $deletedRoomIds)->lockForUpdate()->get()->map(fn (MapElement $record) => $record->getAttributes())->all(),
                    'opening' => Opening::query()->where('map_id', $map->id)->where(function ($query) use ($deletedRoomIds, $roomWallIds): void {
                        $query->whereIn('room_id', $deletedRoomIds);
                        if ($roomWallIds->isNotEmpty()) $query->orWhereIn('wall_id', $roomWallIds);
                    })->lockForUpdate()->get()->map(fn (Opening $record) => $record->getAttributes())->all(),
                ];

                foreach ($extraRecords as $type => $records) {
                    $snapshot[$type] = collect($snapshot[$type] ?? [])
                        ->concat($records)
                        ->unique(fn (array $row) => (int) ($row['id'] ?? 0))
                        ->values()
                        ->all();
                }
            }

            if ($deletedRoomIds->isNotEmpty()) {
                $snapshot['relink_room_dependents'] = [];
                foreach (['walls', 'doors', 'openings', 'map_elements'] as $table) {
                    $relations = DB::table($table)
                        ->where('map_id', $map->id)
                        ->whereIn('room_id', $deletedRoomIds)
                        ->lockForUpdate()
                        ->get(['id', 'room_id']);

                    foreach ($relations as $relation) {
                        $snapshot['relink_room_dependents'][] = [
                            'table' => $table,
                            'id' => (int) $relation->id,
                            'room_id' => (int) $relation->room_id,
                        ];
                    }
                }
            }

            // AI Wall pada Digital Map adalah mirror dari tabel walls. Hapus
            // sumber Wall-nya juga agar sinkronisasi berikutnya tidak membuat
            // mirror yang baru lagi. Wall manual tidak memiliki metadata ini.
            $managedWallIds = collect($snapshot['map_element'] ?? [])
                ->filter(function (array $attributes): bool {
                    $metadata = $attributes['metadata'] ?? null;
                    if (is_string($metadata)) {
                        $metadata = json_decode($metadata, true);
                    }

                    $managed = data_get($metadata, 'ai_wall_managed');
                    return ($managed === true || $managed === 1 || $managed === '1')
                        && (int) data_get($metadata, 'ai_wall_id', 0) > 0;
                })
                ->map(function (array $attributes): int {
                    $metadata = $attributes['metadata'] ?? null;
                    if (is_string($metadata)) {
                        $metadata = json_decode($metadata, true);
                    }
                    return (int) data_get($metadata, 'ai_wall_id', 0);
                })
                ->unique()
                ->values();

            if ($managedWallIds->isNotEmpty()) {
                $alreadySnapshottedWallIds = collect($snapshot['wall'] ?? [])->pluck('id')->map(fn ($id) => (int) $id);
                $additionalWallIds = $managedWallIds->diff($alreadySnapshottedWallIds)->values();

                if ($additionalWallIds->isNotEmpty()) {
                    $sourceWalls = Wall::query()
                        ->where('map_id', $map->id)
                        ->whereIn('id', $additionalWallIds)
                        ->lockForUpdate()
                        ->get();
                    $snapshot['wall'] = array_merge(
                        $snapshot['wall'] ?? [],
                        $sourceWalls->map(fn (Wall $wall) => $wall->getAttributes())->all(),
                    );
                }

                // FK openings.wall_id memakai nullOnDelete. Simpan relasinya
                // agar Undo dapat memasang kembali opening ke Wall yang sama.
                $snapshot['relink_openings'] = Opening::query()
                    ->where('map_id', $map->id)
                    ->whereIn('wall_id', $managedWallIds)
                    ->lockForUpdate()
                    ->get(['id', 'wall_id'])
                    ->map(fn (Opening $opening) => [
                        'id' => (int) $opening->id,
                        'wall_id' => (int) $opening->wall_id,
                    ])
                    ->all();
            }

            foreach ($modelByType as $type => $model) {
                $ids = collect($snapshot[$type] ?? [])
                    ->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values();
                if ($ids->isEmpty()) continue;
                $deleted[$type] += $model::query()
                    ->where('map_id', $map->id)
                    ->whereIn('id', $ids)
                    ->delete();
            }

            if ($managedWallIds->isNotEmpty()) {
                $alreadySelectedWallIds = $items->where('type', 'wall')->pluck('id')->map(fn ($id) => (int) $id);
                $additionalWallIds = $managedWallIds->diff($alreadySelectedWallIds)->values();
                if ($additionalWallIds->isNotEmpty()) {
                    $deleted['wall'] += Wall::query()
                        ->where('map_id', $map->id)
                        ->whereIn('id', $additionalWallIds)
                        ->delete();
                }
            }

            // Persist deletion + Undo history atomically; one browser request and
            // one database transaction keep the index aligned with the snapshot.
            if ($editorHistory !== null) {
                $saved = app(DigitalMapEditorHistoryStore::class)->persist(
                    $map,
                    (int) $request->user()->id,
                    $editorHistory,
                );
                if (!$saved) {
                    throw new RuntimeException('Penyimpanan riwayat Undo/Redo tidak tersedia. Penghapusan dibatalkan.');
                }
            }
        }, 3);

        Cache::put($this->undoCacheKey($map, $request, $undoToken), [
            'map_id' => (int) $map->id,
            'user_id' => (int) $request->user()->id,
            'records' => $snapshot,
        ], now()->addMinutes(self::UNDO_TTL_MINUTES));

        $total = array_sum($deleted);
        $deletedIds = [];
        foreach (array_keys($modelByType) as $type) {
            $deletedIds[$type] = collect($snapshot[$type] ?? [])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        return response()->json([
            'success' => true,
            'message' => "{$total} item berhasil dihapus. Bisa dipulihkan lewat Undo selama 30 menit.",
            'deleted' => $deleted,
            'deleted_ids' => $deletedIds,
            'total' => $total,
            'undo_token' => $undoToken,
            'undo_expires_in' => self::UNDO_TTL_MINUTES * 60,
            'editor_history_saved' => $editorHistory !== null,
            'editor_history' => $editorHistory,
        ]);
    }

    /** Pulihkan snapshot penghapusan terakhir yang dimiliki user dan map ini. */
    public function restore(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'undo_token' => ['required', 'string', 'min:40', 'max:100'],
        ]);

        $editorHistory = app(DigitalMapEditorHistoryStore::class)->validateOptional($request);
        $cacheKey = $this->undoCacheKey($map, $request, $validated['undo_token']);
        $snapshot = Cache::get($cacheKey);

        if (!is_array($snapshot)
            || (int) ($snapshot['map_id'] ?? 0) !== (int) $map->id
            || (int) ($snapshot['user_id'] ?? 0) !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat penghapusan sudah kedaluwarsa atau tidak dapat dipulihkan. Maksimal waktu Undo adalah 30 menit.',
            ], 410);
        }

        $tableByType = [
            'room' => (new Room())->getTable(),
            'map_element' => (new MapElement())->getTable(),
            'wall' => (new Wall())->getTable(),
            'door' => (new Door())->getTable(),
            'opening' => (new Opening())->getTable(),
        ];

        DB::transaction(function () use ($snapshot, $tableByType, $editorHistory, $map, $request): void {
            // Pulihkan induk lebih dahulu agar foreign key pada elemen turunannya valid.
            foreach (array_keys($tableByType) as $type) {
                foreach (($snapshot['records'][$type] ?? []) as $attributes) {
                    $table = $tableByType[$type];
                    $id = (int) ($attributes['id'] ?? 0);
                    if ($id < 1) continue;

                    if (DB::table($table)->where('id', $id)->exists()) {
                        throw ValidationException::withMessages([
                            'undo_token' => ["Data {$type} #{$id} sudah ada kembali. Undo dibatalkan agar data yang ada tidak tertimpa."],
                        ]);
                    }

                    DB::table($table)->insert($attributes);
                }
            }

            // Pulihkan relasi room_id yang sempat dikosongkan FK nullOnDelete.
            $allowedRelationTables = ['walls', 'doors', 'openings', 'map_elements'];
            foreach (($snapshot['records']['relink_room_dependents'] ?? []) as $relation) {
                $table = $relation['table'] ?? '';
                $recordId = (int) ($relation['id'] ?? 0);
                $roomId = (int) ($relation['room_id'] ?? 0);
                if (in_array($table, $allowedRelationTables, true)
                    && $recordId > 0 && $roomId > 0
                    && DB::table($table)->where('id', $recordId)->exists()
                    && DB::table('rooms')->where('id', $roomId)->exists()) {
                    DB::table($table)->where('id', $recordId)->update(['room_id' => $roomId]);
                }
            }

            // Pulihkan FK opening ke AI Wall yang baru saja dipulihkan.
            foreach (($snapshot['records']['relink_openings'] ?? []) as $relation) {
                $openingId = (int) ($relation['id'] ?? 0);
                $wallId = (int) ($relation['wall_id'] ?? 0);
                if ($openingId > 0 && $wallId > 0
                    && DB::table('openings')->where('id', $openingId)->exists()
                    && DB::table('walls')->where('id', $wallId)->exists()) {
                    DB::table('openings')->where('id', $openingId)->update(['wall_id' => $wallId]);
                }
            }

            if ($editorHistory !== null) {
                $saved = app(DigitalMapEditorHistoryStore::class)->persist(
                    $map,
                    (int) $request->user()->id,
                    $editorHistory,
                );
                if (!$saved) {
                    throw new RuntimeException('Riwayat Undo/Redo gagal disimpan. Pemulihan dibatalkan.');
                }
            }
        }, 3);

        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Objek berhasil dipulihkan.',
            'editor_history_saved' => $editorHistory !== null,
            'editor_history' => $editorHistory,
        ]);
    }

    private function undoCacheKey(Map $map, Request $request, string $token): string
    {
        return 'digital-map:bulk-delete-undo:' . $map->id . ':' . $request->user()->id . ':' . $token;
    }
}
