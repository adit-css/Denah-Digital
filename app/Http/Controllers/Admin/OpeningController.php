<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Opening;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class OpeningController extends Controller
{
    /**
     * Replace all manual door/opening geometry for one map.
     * The editor sends the complete current preview, so sync is deterministic.
     */
    public function sync(Request $request, Map $map): JsonResponse
    {
        $openings = $request->input('openings', []);

        if (!is_array($openings)) {
            return response()->json([
                'success' => false,
                'message' => 'Data door/opening tidak valid.',
            ], 422);
        }

        try {
            $saved = DB::transaction(function () use ($map, $openings) {
                $map->openings()->delete();
                $count = 0;

                foreach ($openings as $opening) {
                    if (!is_array($opening)) {
                        continue;
                    }

                    $x1 = $this->clampCoordinate($opening['x1'] ?? null);
                    $y1 = $this->clampCoordinate($opening['y1'] ?? null);
                    $x2 = $this->clampCoordinate($opening['x2'] ?? null);
                    $y2 = $this->clampCoordinate($opening['y2'] ?? null);

                    if ($x1 === null || $y1 === null || $x2 === null || $y2 === null) {
                        continue;
                    }

                    $roomId = isset($opening['room_id']) ? (int) $opening['room_id'] : null;
                    $wallId = isset($opening['wall_id']) ? (int) $opening['wall_id'] : null;

                    if ($roomId && !$map->rooms()->whereKey($roomId)->exists()) $roomId = null;
                    if ($wallId && !$map->walls()->whereKey($wallId)->exists()) $wallId = null;

                    Opening::create([
                        'map_id' => $map->id,
                        'room_id' => $roomId,
                        'wall_id' => $wallId,
                        'x1' => $x1,
                        'y1' => $y1,
                        'x2' => $x2,
                        'y2' => $y2,
                        'type' => in_array(($opening['type'] ?? 'door'), ['door', 'opening', 'gate'], true)
                            ? $opening['type'] : 'door',
                        'side' => in_array(($opening['side'] ?? null), ['top', 'right', 'bottom', 'left', 'custom'], true)
                            ? $opening['side'] : null,
                        'swing' => in_array(($opening['swing'] ?? null), ['in', 'out', 'both', 'none'], true)
                            ? $opening['swing'] : 'none',
                        'confidence' => isset($opening['confidence']) ? max(0, min(1, (float) $opening['confidence'])) : 1,
                        'reason' => isset($opening['reason']) ? (string) $opening['reason'] : 'Door/opening ditambahkan manual oleh admin.',
                    ]);
                    $count++;
                }

                return $count;
            });

            return response()->json([
                'success' => true,
                'count' => $saved,
                'message' => $saved . ' door/opening berhasil disimpan.',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan door/opening.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /** Update endpoint/rotasi satu Door, Gate, atau Opening tanpa mengganti seluruh batch. */
    public function update(Request $request, Map $map, Opening $opening): JsonResponse
    {
        if ((int) $opening->map_id !== (int) $map->id) {
            abort(404);
        }

        $validated = $request->validate([
            'x1' => ['required', 'numeric', 'between:0,100'],
            'y1' => ['required', 'numeric', 'between:0,100'],
            'x2' => ['required', 'numeric', 'between:0,100'],
            'y2' => ['required', 'numeric', 'between:0,100'],
            'side' => ['nullable', 'in:top,right,bottom,left,custom'],
            'swing' => ['nullable', 'in:in,out,both,none'],
            'type' => ['nullable', 'in:door,opening,gate'],
        ]);

        $opening->forceFill([
            'x1' => round((float) $validated['x1'], 4),
            'y1' => round((float) $validated['y1'], 4),
            'x2' => round((float) $validated['x2'], 4),
            'y2' => round((float) $validated['y2'], 4),
            'side' => $validated['side'] ?? $opening->side,
            'swing' => $validated['swing'] ?? $opening->swing,
            'type' => $validated['type'] ?? $opening->type,
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Posisi gerbang berhasil diperbarui.',
            'opening' => $opening->fresh(),
        ]);
    }

    private function clampCoordinate(mixed $value): ?float
    {
        if (!is_numeric($value)) return null;
        return round(max(0, min(100, (float) $value)), 4);
    }
}
