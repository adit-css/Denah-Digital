<?php

namespace App\Support;

use App\Models\Door;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;

/**
 * Keeps geometry attached to a Room when its stored rectangle moves or resizes.
 * Room/Wall/Door/Opening tables use normalized 0-100 coordinates; MapElement
 * uses the digital SVG canvas (1200 x 700).
 */
class RoomGeometrySynchronizer
{
    /**
     * Transform all geometry linked to a room from its current rectangle to a
     * new rectangle. Explicitly selected children can be excluded when the
     * caller is already moving them separately in the same bulk operation.
     *
     * @param array{x:float|int,y:float|int,width:float|int,height:float|int} $newGeometry
     * @param array{wall?:array<int>,door?:array<int>,opening?:array<int>,map_element?:array<int>} $exclude
     * @return array{moved:array<string,int>,geometry_changed:bool}
     */
    public function transform(Room $room, array $newGeometry, array $exclude = []): array
    {
        $old = [
            'x' => (float) $room->x,
            'y' => (float) $room->y,
            'width' => (float) $room->width,
            'height' => (float) $room->height,
        ];
        $new = [
            'x' => round((float) $newGeometry['x'], 4),
            'y' => round((float) $newGeometry['y'], 4),
            'width' => round((float) $newGeometry['width'], 4),
            'height' => round((float) $newGeometry['height'], 4),
        ];

        foreach (['x', 'y', 'width', 'height'] as $key) {
            if (!is_finite($new[$key])) {
                throw new \InvalidArgumentException("Geometri Room {$key} tidak valid.");
            }
        }

        if (
            $new['x'] < 0 || $new['y'] < 0 ||
            $new['width'] <= 0 || $new['height'] <= 0 ||
            $new['x'] + $new['width'] > 100.0001 ||
            $new['y'] + $new['height'] > 100.0001
        ) {
            throw new \InvalidArgumentException('Geometri Room harus berada di dalam denah.');
        }

        $changed = false;
        foreach ($old as $key => $value) {
            if (abs($value - $new[$key]) > 0.00005) {
                $changed = true;
                break;
            }
        }

        if (!$changed) {
            return [
                'moved' => ['walls' => 0, 'doors' => 0, 'openings' => 0, 'map_elements' => 0],
                'geometry_changed' => false,
            ];
        }

        // Transform per-axis. A legacy Room with missing/zero size still moves
        // its linked objects by translation instead of leaving them behind.
        $canTransformChildren = true;
        $moved = ['walls' => 0, 'doors' => 0, 'openings' => 0, 'map_elements' => 0];
        $exclude = array_map(static fn ($ids) => array_fill_keys(array_map('intval', $ids ?? []), true), $exclude);

        if ($canTransformChildren) {
            $walls = Wall::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->lockForUpdate()
                ->get();
            $wallIds = $walls->modelKeys();

            foreach ($walls as $wall) {
                if (isset($exclude['wall'][(int) $wall->id])) {
                    continue;
                }

                [$x1, $y1] = $this->transformPoint((float) $wall->x1, (float) $wall->y1, $old, $new);
                [$x2, $y2] = $this->transformPoint((float) $wall->x2, (float) $wall->y2, $old, $new);
                $this->assertNormalizedPoint($x1, $y1, 'Wall');
                $this->assertNormalizedPoint($x2, $y2, 'Wall');
                $wall->forceFill([
                    'x1' => $x1, 'y1' => $y1,
                    'x2' => $x2, 'y2' => $y2,
                ])->save();
                $moved['walls']++;
            }

            $doors = Door::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->lockForUpdate()
                ->get();

            foreach ($doors as $door) {
                if (isset($exclude['door'][(int) $door->id])) {
                    continue;
                }

                [$x1, $y1] = $this->transformPoint((float) $door->x1, (float) $door->y1, $old, $new);
                [$x2, $y2] = $this->transformPoint((float) $door->x2, (float) $door->y2, $old, $new);
                $this->assertNormalizedPoint($x1, $y1, 'Door');
                $this->assertNormalizedPoint($x2, $y2, 'Door');
                $values = ['x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2];
                if ($door->width !== null) {
                    $oldAxis = in_array($door->side, ['left', 'right'], true) ? $old['height'] : $old['width'];
                    $newAxis = in_array($door->side, ['left', 'right'], true) ? $new['height'] : $new['width'];
                    $axisScale = $oldAxis > 0 ? ($newAxis / $oldAxis) : 1.0;
                    $values['width'] = round((float) $door->width * $axisScale, 4);
                }
                $door->forceFill($values)->save();
                $moved['doors']++;
            }

            $openingQuery = Opening::query()
                ->where('map_id', $room->map_id)
                ->where(function ($query) use ($room, $wallIds): void {
                    $query->where('room_id', $room->id);
                    if ($wallIds !== []) {
                        $query->orWhere(function ($unassigned) use ($wallIds): void {
                            $unassigned->whereNull('room_id')->whereIn('wall_id', $wallIds);
                        });
                    }
                })
                ->lockForUpdate();

            foreach ($openingQuery->get() as $opening) {
                if (isset($exclude['opening'][(int) $opening->id])) {
                    continue;
                }

                $hasEndpoints = is_numeric($opening->x1) && is_numeric($opening->y1)
                    && is_numeric($opening->x2) && is_numeric($opening->y2);
                $values = [];

                if ($hasEndpoints) {
                    [$x1, $y1] = $this->transformPoint((float) $opening->x1, (float) $opening->y1, $old, $new);
                    [$x2, $y2] = $this->transformPoint((float) $opening->x2, (float) $opening->y2, $old, $new);
                    $values += ['x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2];
                    $this->assertNormalizedPoint($x1, $y1, 'Opening');
                    $this->assertNormalizedPoint($x2, $y2, 'Opening');
                    $values['x'] = round(($x1 + $x2) / 2, 4);
                    $values['y'] = round(($y1 + $y2) / 2, 4);
                } elseif (is_numeric($opening->x) && is_numeric($opening->y)) {
                    [$x, $y] = $this->transformPoint((float) $opening->x, (float) $opening->y, $old, $new);
                    $this->assertNormalizedPoint($x, $y, 'Opening');
                    $values['x'] = $x;
                    $values['y'] = $y;
                }

                if (is_numeric($opening->width)) {
                    $scale = $old['width'] > 0 ? ($new['width'] / $old['width']) : 1.0;
                    $values['width'] = round((float) $opening->width * $scale, 4);
                }
                if (is_numeric($opening->height)) {
                    $scale = $old['height'] > 0 ? ($new['height'] / $old['height']) : 1.0;
                    $values['height'] = round((float) $opening->height * $scale, 4);
                }

                if ($values !== []) {
                    $opening->forceFill($values)->save();
                    $moved['openings']++;
                }
            }

            // Digital auxiliary elements linked to this Room use 1200x700 SVG coordinates.
            $oldPx = $this->toCanvasRect($old);
            $newPx = $this->toCanvasRect($new);
            $elements = MapElement::query()
                ->where('map_id', $room->map_id)
                ->where('room_id', $room->id)
                ->where('type', '!=', 'room')
                ->lockForUpdate()
                ->get();

            foreach ($elements as $element) {
                if (isset($exclude['map_element'][(int) $element->id])) {
                    continue;
                }

                $values = [];
                if (is_array($element->points) && $element->points !== []) {
                    $values['points'] = array_map(function ($point) use ($oldPx, $newPx): array {
                        if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                            return $point;
                        }
                        [$x, $y] = $this->transformPoint((float) $point[0], (float) $point[1], $oldPx, $newPx);
                        $this->assertCanvasPoint($x, $y);
                        return [$x, $y];
                    }, $element->points);
                }

                if (is_numeric($element->x) && is_numeric($element->y)) {
                    [$x, $y] = $this->transformPoint((float) $element->x, (float) $element->y, $oldPx, $newPx);
                    $this->assertCanvasPoint($x, $y);
                    $values['x'] = $x;
                    $values['y'] = $y;
                    if (is_numeric($element->width)) {
                        $scale = $oldPx['width'] > 0 ? ($newPx['width'] / $oldPx['width']) : 1.0;
                        $values['width'] = round((float) $element->width * $scale, 4);
                    }
                    if (is_numeric($element->height)) {
                        $scale = $oldPx['height'] > 0 ? ($newPx['height'] / $oldPx['height']) : 1.0;
                        $values['height'] = round((float) $element->height * $scale, 4);
                    }
                }

                if ($values !== []) {
                    $element->forceFill($values)->save();
                    $moved['map_elements']++;
                }
            }
        }

        $room->forceFill($new)->save();

        // Keep the digital Room rectangle aligned when movement starts in /rooms.
        $digitalRoom = MapElement::query()
            ->where('map_id', $room->map_id)
            ->where('room_id', $room->id)
            ->where('type', 'room')
            ->lockForUpdate()
            ->first();

        if ($digitalRoom) {
            $digitalRoom->forceFill($this->toCanvasRect($new))->save();
        }

        return ['moved' => $moved, 'geometry_changed' => true];
    }

    private function assertNormalizedPoint(float $x, float $y, string $label): void
    {
        if ($x < -0.0001 || $x > 100.0001 || $y < -0.0001 || $y > 100.0001) {
            throw new \InvalidArgumentException("Perubahan Room membuat geometri {$label} keluar dari batas denah. Geser/perbaiki objek terkait terlebih dahulu.");
        }
    }

    private function assertCanvasPoint(float $x, float $y): void
    {
        if ($x < -0.01 || $x > 1200.01 || $y < -0.01 || $y > 700.01) {
            throw new \InvalidArgumentException('Perubahan Room membuat elemen digital terkait keluar dari batas canvas.');
        }
    }

    /** @return array{0:float,1:float} */
    private function transformPoint(float $x, float $y, array $old, array $new): array
    {
        $oldWidth = (float) ($old['width'] ?? 0);
        $oldHeight = (float) ($old['height'] ?? 0);
        $relativeX = $oldWidth > 0 ? (($x - (float) $old['x']) / $oldWidth) : null;
        $relativeY = $oldHeight > 0 ? (($y - (float) $old['y']) / $oldHeight) : null;

        return [
            round($relativeX === null
                ? (float) $new['x'] + ($x - (float) $old['x'])
                : (float) $new['x'] + ($relativeX * (float) $new['width']), 4),
            round($relativeY === null
                ? (float) $new['y'] + ($y - (float) $old['y'])
                : (float) $new['y'] + ($relativeY * (float) $new['height']), 4),
        ];
    }

    /** Convert the normalized Room rectangle to the digital editor SVG canvas. */
    private function toCanvasRect(array $geometry): array
    {
        return [
            'x' => round((float) $geometry['x'] * 12, 4),
            'y' => round((float) $geometry['y'] * 7, 4),
            'width' => round((float) $geometry['width'] * 12, 4),
            'height' => round((float) $geometry['height'] * 7, 4),
        ];
    }
}
