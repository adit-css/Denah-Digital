<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\AiWallController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AiWallCandidateFilterTest extends TestCase
{
    public function test_long_image_frame_lines_are_rejected_but_internal_walls_are_not(): void
    {
        $this->assertTrue($this->invoke('isLikelyImageFrameWall', [
            'x1' => 2.5, 'y1' => 3.5, 'x2' => 97.5, 'y2' => 3.5,
        ]));

        $this->assertTrue($this->invoke('isLikelyImageFrameWall', [
            'x1' => 2.5, 'y1' => 3.5, 'x2' => 2.5, 'y2' => 96.5,
        ]));

        $this->assertFalse($this->invoke('isLikelyImageFrameWall', [
            'x1' => 24.5, 'y1' => 45.0, 'x2' => 76.5, 'y2' => 45.0,
        ]));
    }

    public function test_ai_extra_overlapping_room_perimeter_is_filtered(): void
    {
        $baseline = [[
            'room_id' => 381,
            'x1' => 24.5, 'y1' => 28.5,
            'x2' => 42.5, 'y2' => 28.5,
        ]];

        $sameEdgeWithSmallCoordinateDrift = [
            'x1' => 24.6, 'y1' => 28.8,
            'x2' => 42.6, 'y2' => 28.8,
        ];
        $this->assertTrue($this->invoke(
            'isCoveredByRoomPerimeter',
            $sameEdgeWithSmallCoordinateDrift,
            $baseline,
        ));

        $separateCorridorWall = [
            'x1' => 45.0, 'y1' => 28.5,
            'x2' => 65.0, 'y2' => 28.5,
        ];
        $this->assertFalse($this->invoke('isCoveredByRoomPerimeter', $separateCorridorWall, $baseline));
    }

    private function invoke(string $method, mixed ...$arguments): mixed
    {
        $reflection = new ReflectionMethod(AiWallController::class, $method);
        $reflection->setAccessible(true);
        $controller = (new \ReflectionClass(AiWallController::class))->newInstanceWithoutConstructor();

        return $reflection->invoke($controller, ...$arguments);
    }
}
