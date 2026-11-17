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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BulkMapDeletionController extends Controller
{
    /**
     * Hapus beberapa record yang dipilih pada satu denah.
     * Semua query dibatasi map_id dan seluruh operasi berjalan atomik.
     * Relasi room_id/wall_id mengikuti FK nullOnDelete; tidak ada cascade
     * penghapusan manual terhadap elemen yang tidak dipilih.
     */
    public function destroy(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.type' => ['required', 'string', 'in:room,wall,opening,door,map_element'],
            'items.*.id' => ['required', 'integer', 'min:1'],
        ]);

        // Hilangkan duplikat pasangan type + id agar tidak dihitung dua kali.
        $items = collect($validated['items'])
            ->unique(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values();

        $deleted = [
            'room' => 0,
            'wall' => 0,
            'opening' => 0,
            'door' => 0,
            'map_element' => 0,
        ];

        $roomPhotoPaths = [];

        DB::transaction(function () use ($map, $items, &$deleted, &$roomPhotoPaths): void {
            $modelByType = [
                'room' => Room::class,
                'wall' => Wall::class,
                'opening' => Opening::class,
                'door' => Door::class,
                'map_element' => MapElement::class,
            ];

            foreach ($items->groupBy('type') as $type => $group) {
                $ids = $group->pluck('id')->map(fn ($id) => (int) $id)->unique()->values();
                $model = $modelByType[$type];

                $query = $model::query()
                    ->where('map_id', $map->id)
                    ->whereIn('id', $ids);

                // Jangan biarkan request lintas-map menghapus sebagian data saja.
                $foundIds = $query->pluck('id')->map(fn ($id) => (int) $id);
                if ($foundIds->count() !== $ids->count()) {
                    throw ValidationException::withMessages([
                        'items' => ["Sebagian {$type} tidak ditemukan pada denah ini. Muat ulang halaman lalu coba lagi."],
                    ]);
                }

                if ($type === 'room') {
                    $roomPhotoPaths = $query->pluck('photo_path')->filter()->values()->all();
                }

                $deleted[$type] = $query->delete();
            }
        }, 3);

        if ($roomPhotoPaths) {
            Storage::disk('public')->delete($roomPhotoPaths);
        }

        $total = array_sum($deleted);

        return response()->json([
            'success' => true,
            'message' => "{$total} item berhasil dihapus.",
            'deleted' => $deleted,
            'total' => $total,
        ]);
    }
}
