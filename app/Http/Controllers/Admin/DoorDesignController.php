<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalMapDesign;
use App\Models\Door;
use App\Models\Map;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoorDesignController extends Controller
{
    public function update(Request $request, Map $map, Door $door): JsonResponse
    {
        if ((int) $door->map_id !== (int) $map->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pintu tidak termasuk dalam denah ini.',
            ], 404);
        }

        $validated = $request->validate([
            'design' => ['sometimes', 'string', 'in:standard,sliding,double,folding,gate,glass,shutter'],
            'design_asset_id' => ['present', 'nullable', 'integer'],
        ]);

        $assetId = $validated['design_asset_id'] ?? null;
        if ($assetId !== null) {
            $assetExists = DigitalMapDesign::query()
                ->where('id', $assetId)
                ->where('map_id', $map->id)
                ->where('category', 'door')
                ->exists();

            if (!$assetExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Model pintu tidak ditemukan pada galeri denah ini.',
                ], 422);
            }
        }

        $values = ['design_asset_id' => $assetId];
        if (array_key_exists('design', $validated)) {
            $values['design'] = $validated['design'];
        } elseif ($assetId !== null) {
            $values['design'] = 'standard';
        }

        $door->forceFill($values)->save();

        return response()->json([
            'success' => true,
            'message' => 'Desain pintu berhasil diperbarui.',
            'door' => $door->fresh(),
        ]);
    }
}
