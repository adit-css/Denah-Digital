<?php

namespace Tests\Unit;

use App\Models\Map;
use App\Support\DigitalMapCanvasSettings;
use PHPUnit\Framework\TestCase;

class DigitalMapCanvasSettingsTest extends TestCase
{
    public function test_new_maps_use_a_logical_1400_by_800_canvas(): void
    {
        $map = new Map(['digital_design_settings' => []]);

        self::assertSame([
            'width' => 1400,
            'height' => 800,
        ], DigitalMapCanvasSettings::dimensions($map));
    }

    public function test_expanded_canvas_opens_up_normalized_room_coordinates_without_rescaling_old_geometry(): void
    {
        $map = new Map([
            'digital_design_settings' => [
                'canvas' => ['width' => 2000, 'height' => 1000],
            ],
        ]);

        self::assertSame([
            'width' => 2000,
            'height' => 1000,
        ], DigitalMapCanvasSettings::dimensions($map));
        self::assertEqualsWithDelta(2000 / 12, DigitalMapCanvasSettings::normalizedBounds($map)['max_x'], 0.0001);
        self::assertEqualsWithDelta(1000 / 7, DigitalMapCanvasSettings::normalizedBounds($map)['max_y'], 0.0001);
    }

    public function test_extra_canvas_space_defaults_to_200_by_100_pixels(): void
    {
        $map = new Map(['digital_design_settings' => []]);

        self::assertSame([
            'width' => 200,
            'height' => 100,
        ], DigitalMapCanvasSettings::extraDimensions($map));
    }

    public function test_extra_canvas_space_can_be_reduced_to_zero_without_shrinking_base_drawing(): void
    {
        $map = new Map([
            'digital_design_settings' => [
                'canvas' => ['width' => 1200, 'height' => 700],
            ],
        ]);

        self::assertSame([
            'width' => 1200,
            'height' => 700,
        ], DigitalMapCanvasSettings::dimensions($map));
        self::assertSame([
            'width' => 0,
            'height' => 0,
        ], DigitalMapCanvasSettings::extraDimensions($map));
    }

    public function test_legacy_viewport_width_values_are_ignored_instead_of_becoming_canvas_dimensions(): void
    {
        $map = new Map([
            'digital_design_settings' => [
                'canvas' => ['width' => 1484, 'height' => 800],
            ],
        ]);

        self::assertSame([
            'width' => 1400,
            'height' => 800,
        ], DigitalMapCanvasSettings::dimensions($map));
    }

    public function test_canvas_dimensions_are_clamped_to_supported_limits(): void
    {
        $map = new Map([
            'digital_design_settings' => [
                'canvas' => ['width' => 5000, 'height' => 5000],
            ],
        ]);

        self::assertSame([
            'width' => 4000,
            'height' => 3000,
        ], DigitalMapCanvasSettings::dimensions($map));
    }
}
