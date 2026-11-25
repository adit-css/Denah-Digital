<?php

namespace App\Support;

use App\Models\Map;

/**
 * Shared logical canvas dimensions for the admin editor and public map.
 * Existing map geometry keeps its original 1200 x 700 coordinate origin;
 * increasing this canvas only adds editable space to the right/bottom.
 */
final class DigitalMapCanvasSettings
{
    public const BASE_WIDTH = 1200;
    public const BASE_HEIGHT = 700;
    public const DEFAULT_WIDTH = 1400;
    public const DEFAULT_HEIGHT = 800;
    // A 0 px extension means the original 1200x700 drawing area, not a zero-sized SVG.
    public const MIN_WIDTH = self::BASE_WIDTH;
    public const MIN_HEIGHT = self::BASE_HEIGHT;
    public const MAX_WIDTH = 4000;
    public const MAX_HEIGHT = 3000;

    /** @return array{width:int,height:int} */
    public static function dimensions(Map $map): array
    {
        $settings = is_array($map->digital_design_settings)
            ? $map->digital_design_settings
            : [];
        $canvas = is_array($settings['canvas'] ?? null) ? $settings['canvas'] : [];

        return [
            'width' => self::clampDimension($canvas['width'] ?? self::DEFAULT_WIDTH, self::MIN_WIDTH, self::MAX_WIDTH, self::DEFAULT_WIDTH),
            'height' => self::clampDimension($canvas['height'] ?? self::DEFAULT_HEIGHT, self::MIN_HEIGHT, self::MAX_HEIGHT, self::DEFAULT_HEIGHT),
        ];
    }

    /** @return array{width:int,height:int} Additional editable space beyond the original drawing bounds. */
    public static function extraDimensions(Map $map): array
    {
        $dimensions = self::dimensions($map);

        return [
            'width' => max(0, $dimensions['width'] - self::BASE_WIDTH),
            'height' => max(0, $dimensions['height'] - self::BASE_HEIGHT),
        ];
    }

    /** @return array{max_x:float,max_y:float} Normalized Room/Door coordinates on the original 1200x700 scale. */
    public static function normalizedBounds(Map $map): array
    {
        $dimensions = self::dimensions($map);

        return [
            'max_x' => round($dimensions['width'] / 12, 4),
            'max_y' => round($dimensions['height'] / 7, 4),
        ];
    }

    private static function clampDimension(mixed $value, int $minimum, int $maximum, int $fallback): int
    {
        if (!is_numeric($value)) {
            return $fallback;
        }

        $integerValue = (int) round((float) $value);
        // Older versions sometimes persisted the browser viewport width (e.g. 1484px)
        // instead of a logical canvas dimension. Keep the safe default for those stale values.
        // Valid size controls still move in 100px steps.
        if ($integerValue % 100 !== 0) {
            return $fallback;
        }

        return max($minimum, min($maximum, $integerValue));
    }
}
