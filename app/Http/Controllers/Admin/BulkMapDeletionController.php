<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkMapDeletionController extends Controller
{
    private const UNDO_TTL_MINUTES = 60;

    /** Hapus pilihan dengan snapshot server-side supaya bisa di-Undo. */
    public function destroy(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.type' => ['required', 'string', 'in:room,wall,opening,door,map_element'],
            'items.*.id' => ['required', 'integer', 'min:1'],
        ]);

        $items = collect($validated['items'])
            ->unique(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values();

        $modelByType = [
            'room' => Room::class,
            'map_element' => MapElement::class,
            'wall' => Wall::class,
            'opening' => Opening::class,
            'door' => Door::class,
        ];
        $snapshots = [];
        $deleted = array_fill_keys(array_keys($modelByType), 0);
        $undoToken = (string) Str::uuid();
        $cacheKey = $this->cacheKey($undoToken);
        $userId = (int) $request->user()->id;

        try {
            DB::transaction(function () use (
                $map,
                $items,
                $modelByType,
                &$snapshots,
                &$deleted,
                $cacheKey,
                $userId
            ): void {
                // Snapshot seluruh jenis objek sebelum menghapus apa pun. Dengan
                // begitu FK room_id/wall_id asli tidak hilang akibat nullOnDelete.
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

                    $snapshots[$type] = $records->map(fn ($record) => $record->getAttributes())->all();
                }

                // Cache disimpan sebelum delete. Jika cache gagal ditulis, transaksi
                // database ikut batal sehingga objek tidak hilang tanpa Undo.
                Cache::store('file')->put($cacheKey, [
                    'map_id' => (int) $map->id,
                    'user_id' => $userId,
                    'records' => $snapshots,
                ], now()->addMinutes(self::UNDO_TTL_MINUTES));

                foreach ($items->groupBy('type') as $type => $group) {
                    $ids = $group->pluck('id')->map(fn ($id) => (int) $id)->unique()->values();
                    $deleted[$type] = $modelByType[$type]::query()
                        ->where('map_id', $map->id)
                        ->whereIn('id', $ids)
                        ->delete();
                }
            }, 3);
        } catch (\Throwable $exception) {
            Cache::store('file')->forget($cacheKey);
            throw $exception;
        }

        $total = array_sum($deleted);

        return response()->json([
            'success' => true,
            'message' => "{$total} item berhasil dihapus. Gunakan Undo untuk memulihkannya.",
            'deleted' => $deleted,
            'total' => $total,
            'undo_token' => $undoToken,
            'undo_expires_in_minutes' => self::UNDO_TTL_MINUTES,
        ]);
    }

    /** Pulihkan snapshot hasil penghapusan untuk admin dan denah yang sama. */
    public function restore(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'undo_token' => ['required', 'uuid'],
        ]);

        $cacheKey = $this->cacheKey($validated['undo_token']);
        $snapshot = Cache::store('file')->get($cacheKey);

        if (!$snapshot
            || (int) ($snapshot['map_id'] ?? 0) !== (int) $map->id
            || (int) ($snapshot['user_id'] ?? 0) !== (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'undo_token' => ['Riwayat penghapusan sudah kedaluwarsa atau tidak cocok. Hapus ulang objek jika masih diperlukan.'],
            ]);
        }

        // Urutan mengikuti foreign key: rooms -> map_elements/walls/doors -> openings.
        $restoreOrder = [
            'room' => Room::class,
            'map_element' => MapElement::class,
            'wall' => Wall::class,
            'door' => Door::class,
            'opening' => Opening::class,
        ];
        $restored = array_fill_keys(array_keys($restoreOrder), 0);

        DB::transaction(function () use ($map, $snapshot, $restoreOrder, &$restored): void {
            foreach ($restoreOrder as $type => $modelClass) {
                foreach (($snapshot['records'][$type] ?? []) as $attributes) {
                    if ((int) ($attributes['map_id'] ?? 0) !== (int) $map->id || empty($attributes['id'])) {
                        throw ValidationException::withMessages([
                            'undo_token' => ['Snapshot tidak valid untuk denah ini.'],
                        ]);
                    }

                    $table = (new $modelClass())->getTable();
                    if (DB::table($table)->where('id', $attributes['id'])->exists()) {
                        throw ValidationException::withMessages([
                            'undo_token' => ["Tidak dapat Undo karena ID {$type} #{$attributes['id']} sudah digunakan oleh data lain."],
                        ]);
                    }

                    DB::table($table)->insert($attributes);
                    $restored[$type]++;
                }
            }
        }, 3);

        Cache::store('file')->forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => array_sum($restored) . ' item berhasil dipulihkan.',
            'restored' => $restored,
            'total' => array_sum($restored),
        ]);
    }

    private function cacheKey(string $token): string
    {
        return 'digital-map:bulk-delete-undo:' . $token;
    }
}
