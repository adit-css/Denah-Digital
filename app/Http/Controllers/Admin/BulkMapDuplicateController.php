<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Door;
use App\Models\Opening;
use App\Models\Wall;
use App\Support\DigitalMapCanvasSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkMapDuplicateController extends Controller
{
    public function duplicate(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string|in:door,opening,wall',
            'id' => 'required|integer|min:1',
        ]);

        $duplicate = match ($validated['type']) {
            'door' => $this->duplicateDoor($map, (int) $validated['id']),
            'opening' => $this->duplicateOpeningDoor($map, (int) $validated['id']),
            'wall' => $this->duplicateWall($map, (int) $validated['id']),
        };

        return response()->json([
            'success' => true,
            'message' => $duplicate['message'],
            'type' => $duplicate['type'],
            'id' => $duplicate['id'],
        ], 201);
    }

    private function duplicateDoor(Map $map, int $id): array
    {
        $source = $map->doors()->whereKey($id)->firstOrFail();
        $copy = DB::transaction(function () use ($map, $source) {
            $copy = $source->replicate();
            $copy->map_id = $map->id;
            [$dx, $dy] = $this->normalizedOffset([
                (float) $source->x1, (float) $source->x2,
            ], [
                (float) $source->y1, (float) $source->y2,
            ]);
            $copy->x1 = round((float) $source->x1 + $dx, 4);
            $copy->x2 = round((float) $source->x2 + $dx, 4);
            $copy->y1 = round((float) $source->y1 + $dy, 4);
            $copy->y2 = round((float) $source->y2 + $dy, 4);
            $copy->reason = trim((string) ($source->reason ?? '') . ' (Duplikat manual).');
            $copy->save();
            return $copy;
        }, 3);

        return ['type' => 'door', 'id' => (int) $copy->id, 'message' => 'Pintu berhasil diduplikat.'];
    }

    private function duplicateOpeningDoor(Map $map, int $id): array
    {
        $source = $map->openings()
            ->whereKey($id)
            ->whereIn('type', ['door', 'gate'])
            ->firstOrFail();
        $copy = DB::transaction(function () use ($map, $source) {
            $copy = $source->replicate();
            $copy->map_id = $map->id;
            [$dx, $dy] = $this->normalizedOffset([
                (float) $source->x1, (float) $source->x2,
            ], [
                (float) $source->y1, (float) $source->y2,
            ]);
            $copy->x1 = round((float) $source->x1 + $dx, 4);
            $copy->x2 = round((float) $source->x2 + $dx, 4);
            $copy->y1 = round((float) $source->y1 + $dy, 4);
            $copy->y2 = round((float) $source->y2 + $dy, 4);
            if (is_numeric($source->x)) $copy->x = round((float) $source->x + $dx, 4);
            if (is_numeric($source->y)) $copy->y = round((float) $source->y + $dy, 4);
            $copy->reason = trim((string) ($source->reason ?? '') . ' (Duplikat manual).');
            $copy->save();
            return $copy;
        }, 3);

        return ['type' => 'opening', 'id' => (int) $copy->id, 'message' => 'Pintu berhasil diduplikat.'];
    }

    private function duplicateWall(Map $map, int $id): array
    {
        $sourceElement = $map->mapElements()->whereKey($id)->where('type', 'wall')->first();
        if ($sourceElement) {
            $copy = DB::transaction(function () use ($map, $sourceElement) {
                $copy = $sourceElement->replicate();
                $copy->map_id = $map->id;
                $canvas = DigitalMapCanvasSettings::dimensions($map);
                $canvasWidth = (float) ($canvas['width'] ?? 1200);
                $canvasHeight = (float) ($canvas['height'] ?? 700);
                $points = $sourceElement->points;
                if (!is_array($points) && is_string($points)) {
                    $decodedPoints = json_decode($points, true);
                    $points = is_array($decodedPoints) ? $decodedPoints : [];
                }
                $points = is_array($points) ? $points : [];
                $bounds = $this->pointBounds($points);
                $dx = 18.0;
                $dy = 14.0;
                if ($bounds) {
                    if ($bounds['max_x'] + $dx > $canvasWidth) $dx = -$dx;
                    if ($bounds['min_x'] + $dx < 0) $dx = 0;
                    if ($bounds['max_y'] + $dy > $canvasHeight) $dy = -$dy;
                    if ($bounds['min_y'] + $dy < 0) $dy = 0;
                }
                if ($points) $copy->points = $this->translatePoints($points, $dx, $dy);
                if (is_numeric($sourceElement->x)) $copy->x = max(0, min($canvasWidth, (float) $sourceElement->x + $dx));
                if (is_numeric($sourceElement->y)) $copy->y = max(0, min($canvasHeight, (float) $sourceElement->y + $dy));
                $copy->z_index = (int) ($sourceElement->z_index ?? 0) + 1;
                $copy->save();
                return $copy;
            }, 3);

            return ['type' => 'wall', 'id' => (int) $copy->id, 'message' => 'Dinding berhasil diduplikat.'];
        }

        // Backward compatibility for maps whose Wall is still stored in the
        // canonical walls table instead of MapElement(type=wall).
        $sourceWall = $map->walls()->whereKey($id)->firstOrFail();
        $copy = DB::transaction(function () use ($map, $sourceWall) {
            $copy = $sourceWall->replicate();
            $copy->map_id = $map->id;
            [$dx, $dy] = $this->normalizedOffset([
                (float) $sourceWall->x1, (float) $sourceWall->x2,
            ], [
                (float) $sourceWall->y1, (float) $sourceWall->y2,
            ]);
            $copy->x1 = round((float) $sourceWall->x1 + $dx, 4);
            $copy->x2 = round((float) $sourceWall->x2 + $dx, 4);
            $copy->y1 = round((float) $sourceWall->y1 + $dy, 4);
            $copy->y2 = round((float) $sourceWall->y2 + $dy, 4);
            $copy->reason = trim((string) ($sourceWall->reason ?? '') . ' (Duplikat manual).');
            $copy->save();
            return $copy;
        }, 3);

        return ['type' => 'wall', 'id' => (int) $copy->id, 'message' => 'Dinding berhasil diduplikat.'];
    }

    private function normalizedOffset(array $xs, array $ys): array
    {
        $dx = 1.25;
        $dy = 1.25;
        if (max($xs) + $dx > 100) $dx = -$dx;
        if (min($xs) + $dx < 0) $dx = 0;
        if (max($ys) + $dy > 100) $dy = -$dy;
        if (min($ys) + $dy < 0) $dy = 0;
        return [$dx, $dy];
    }

    private function pointBounds(array $points): ?array
    {
        $xs = [];
        $ys = [];
        $walk = function (array $node) use (&$walk, &$xs, &$ys): void {
            if (array_is_list($node) && count($node) >= 2 && is_numeric($node[0]) && is_numeric($node[1])) {
                $xs[] = (float) $node[0];
                $ys[] = (float) $node[1];
                return;
            }
            if (isset($node['x'], $node['y']) && is_numeric($node['x']) && is_numeric($node['y'])) {
                $xs[] = (float) $node['x'];
                $ys[] = (float) $node['y'];
                return;
            }
            foreach ($node as $child) if (is_array($child)) $walk($child);
        };
        $walk($points);
        if (!$xs || !$ys) return null;
        return ['min_x' => min($xs), 'max_x' => max($xs), 'min_y' => min($ys), 'max_y' => max($ys)];
    }

    private function translatePoints(array $points, float $dx, float $dy): array
    {
        foreach ($points as $key => $point) {
            if (!is_array($point)) continue;
            if (array_is_list($point) && count($point) >= 2 && is_numeric($point[0]) && is_numeric($point[1])) {
                $point[0] = round((float) $point[0] + $dx, 4);
                $point[1] = round((float) $point[1] + $dy, 4);
                $points[$key] = $point;
            } elseif (isset($point['x'], $point['y']) && is_numeric($point['x']) && is_numeric($point['y'])) {
                $point['x'] = round((float) $point['x'] + $dx, 4);
                $point['y'] = round((float) $point['y'] + $dy, 4);
                $points[$key] = $point;
            } else {
                $points[$key] = $this->translatePoints($point, $dx, $dy);
            }
        }
        return $points;
    }
}
