<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DigitalMapLabelVisibilityController extends Controller
{
    public function update(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'visible' => ['required', 'boolean'],
            'targets' => ['required', 'array', 'min:1'],
            'targets.*.type' => ['required', 'in:room,map_element'],
            'targets.*.id' => ['required', 'integer', 'min:1'],
        ]);

        $visible = (bool) $validated['visible'];
        $updated = 0;
        $failed = [];

        DB::transaction(function () use ($map, $validated, $visible, &$updated, &$failed) {
            foreach ($validated['targets'] as $target) {
                if ($target['type'] === 'room') {
                    $room = $map->rooms()->whereKey($target['id'])->first();
                    if (!$room) { $failed[] = 'Room #' . $target['id']; continue; }
                    $room->label_visible = $visible;
                    $room->save();
                    $updated++;
                    continue;
                }

                $element = $map->mapElements()->whereKey($target['id'])->first();
                if (!$element) { $failed[] = 'Elemen #' . $target['id']; continue; }
                $metadata = is_array($element->metadata) ? $element->metadata : [];
                $metadata['show_label'] = $visible;
                $element->metadata = $metadata;
                $element->save();
                if ($element->room_id) {
                    $map->rooms()->whereKey($element->room_id)->update(['label_visible' => $visible]);
                }
                $updated++;
            }
        });

        return response()->json([
            'success' => count($failed) === 0,
            'updated' => $updated,
            'failed' => $failed,
            'message' => $updated . ' label berhasil diperbarui.' . (count($failed) ? ' Gagal: ' . implode(', ', $failed) : ''),
        ], count($failed) ? 207 : 200);
    }
}
