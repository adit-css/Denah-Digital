<?php

namespace App\Support;

use App\Models\MapElement;
use App\Models\Room;
use Illuminate\Support\Collection;

/**
 * Determines which legacy Room rows are genuinely represented by a digital
 * room rectangle. A room_id alone is not enough: stale/misplaced MapElements
 * must not make the canonical Room disappear from the map.
 */
final class DigitalMapRoomMirrorResolver
{
    /**
     * @return array<int> Room IDs whose digital room rectangle matches the
     *                    canonical Room geometry on the current canvas.
     */
    public static function matchingRoomIds(
        Collection $rooms,
        Collection $elements
    ): array {
        $roomsById = $rooms->keyBy(static fn ($room): int => (int) $room->id);

        return $elements
            ->filter(static fn ($element): bool => ($element->type ?? null) === 'room' && !empty($element->room_id))
            ->filter(static function ($element) use ($roomsById): bool {
                $room = $roomsById->get((int) $element->room_id);
                return self::geometryMatches($room, $element);
            })
            ->map(static fn ($element): int => (int) $element->room_id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Backwards-compatible name used by the Digital Map editor Blade view.
     * Only geometrically matching mirrors are considered linked; a stale
     * room_id must not hide the canonical Room from the selector.
     *
     * @return array<int>
     */
    public static function linkedRoomIds(Collection $rooms, Collection $elements): array
    {
        return self::matchingRoomIds($rooms, $elements);
    }

    public static function geometryMatches(
        ?Room $room,
        MapElement $element
    ): bool {
        if (!$room
            || (int) $room->map_id !== (int) $element->map_id
            || (int) $room->id !== (int) $element->room_id) {
            return false;
        }

        foreach (['x', 'y', 'width', 'height'] as $field) {
            if (!is_numeric($room->{$field}) || !is_numeric($element->{$field})) {
                return false;
            }
        }

        // Room uses normalized 0-100 coordinates; MapElement uses canvas px.
        // Geometry Room tetap memakai bidang asal 1200 × 700 px. Canvas yang
        // diperluas hanya menambah ruang kosong di kanan/bawah; ia tidak
        // meregangkan koordinat Room yang sudah tersimpan.
        $sourceWidth = (float) DigitalMapCanvasSettings::BASE_WIDTH;
        $sourceHeight = (float) DigitalMapCanvasSettings::BASE_HEIGHT;
        $expected = [
            'x' => (float) $room->x * ($sourceWidth / 100),
            'y' => (float) $room->y * ($sourceHeight / 100),
            'width' => (float) $room->width * ($sourceWidth / 100),
            'height' => (float) $room->height * ($sourceHeight / 100),
        ];
        $actual = [
            'x' => (float) $element->x,
            'y' => (float) $element->y,
            'width' => (float) $element->width,
            'height' => (float) $element->height,
        ];

        if ($expected['width'] <= 0 || $expected['height'] <= 0
            || $actual['width'] <= 0 || $actual['height'] <= 0) {
            return false;
        }

        $widthDifference = abs($actual['width'] - $expected['width']) / max($actual['width'], $expected['width']);
        $heightDifference = abs($actual['height'] - $expected['height']) / max($actual['height'], $expected['height']);
        $actualCenterX = $actual['x'] + ($actual['width'] / 2);
        $actualCenterY = $actual['y'] + ($actual['height'] / 2);
        $expectedCenterX = $expected['x'] + ($expected['width'] / 2);
        $expectedCenterY = $expected['y'] + ($expected['height'] / 2);
        $centerDistance = hypot($actualCenterX - $expectedCenterX, $actualCenterY - $expectedCenterY);
        $positionTolerance = max(24.0, min($sourceWidth, $sourceHeight) * 0.035);

        return $widthDifference <= 0.15
            && $heightDifference <= 0.15
            && $centerDistance <= $positionTolerance;
    }
}
