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

                    $roomId = isset($opening['room_id'])
                        ? (int) $opening['room_id']
                        : null;

                    if ($roomId && !$map->rooms()->whereKey($roomId)->exists()) {
                        $roomId = null;
                    }

                    Opening::create([
                        'map_id' => $map->id,
                        'room_id' => $roomId,
                        'x1' => $x1,
                        'y1' => $y1,
                        'x2' => $x2,
                        'y2' => $y2,
                        'type' => in_array(($opening['type'] ?? 'door'), ['door', 'opening'], true)
                            ? $opening['type']
                            : 'door',
                        'swing' => isset($opening['swing']) ? (string) $opening['swing'] : null,
                        'confidence' => isset($opening['confidence'])
                            ? max(0, min(1, (float) $opening['confidence']))
                            : 1,
                        'reason' => isset($opening['reason'])
                            ? (string) $opening['reason']
                            : 'Door/opening ditambahkan manual oleh admin.',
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

    public function update(Request $request, Map $map, Opening $opening): JsonResponse
    {
        if ((int) $opening->map_id !== (int) $map->id) {
            return response()->json(['success' => false, 'message' => 'Bukaan/pintu bukan milik denah ini.'], 404);
        }

        $validated = $request->validate([
            'x1' => ['sometimes', 'numeric', 'between:0,100'],
            'y1' => ['sometimes', 'numeric', 'between:0,100'],
            'x2' => ['sometimes', 'numeric', 'between:0,100'],
            'y2' => ['sometimes', 'numeric', 'between:0,100'],
            'type' => ['sometimes', 'string', 'in:door,opening,gate'],
            'side' => ['sometimes', 'nullable', 'string', 'in:top,right,bottom,left,custom'],
            'swing' => ['sometimes', 'nullable', 'string', 'in:in,out,both,none'],
            'design' => ['sometimes', 'string', 'in:standard,sliding,double,folding,gate,glass,shutter'],
            'design_asset_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $assetId = $validated['design_asset_id'] ?? null;
        if ($assetId !== null) {
            $exists = $map->digitalDesigns()->whereKey($assetId)->where('category', 'door')->exists();
            if (!$exists) {
                return response()->json(['success' => false, 'message' => 'Model pintu tidak ditemukan pada galeri denah ini.'], 422);
            }
        }

        $values = array_intersect_key($validated, array_flip(['x1','y1','x2','y2','type','side','swing','design','design_asset_id']));
        if (array_key_exists('design_asset_id', $validated) && $assetId !== null && !array_key_exists('design', $values)) {
            $values['design'] = 'standard';
        }

        if ($values) $opening->forceFill($values)->save();

        return response()->json([
            'success' => true,
            'message' => 'Pintu/bukaan berhasil diperbarui.',
            'opening' => $opening->fresh(),
        ]);
    }

    private function clampCoordinate(mixed $value): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }

        return round(max(0, min(100, (float) $value)), 4);
    }
}
