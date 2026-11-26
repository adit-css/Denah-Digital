<?php

namespace Tests\Unit;

use App\Support\RoomPerimeterWallBuilder;
use PHPUnit\Framework\TestCase;

class RoomPerimeterWallBuilderTest extends TestCase
{
    public function test_every_room_gets_four_perimeter_sides_even_if_ai_marks_a_side_not_wall(): void
    {
        $builder = new RoomPerimeterWallBuilder();
        $walls = $builder->build([
            ['id' => 10, 'x' => 10, 'y' => 20, 'width' => 30, 'height' => 15],
        ], [
            10 => [
                'top' => ['status' => 'confirmed', 'confidence' => 0.9],
                'right' => ['status' => 'not_wall', 'confidence' => 0.95],
                'bottom' => ['status' => 'uncertain', 'confidence' => 0.6],
                'left' => ['status' => 'confirmed', 'confidence' => 0.9],
            ],
        ]);

        self::assertCount(4, $walls);
        self::assertSame(['top', 'right', 'bottom', 'left'], array_column($walls, 'side'));
        self::assertSame([10, 10, 10, 10], array_column($walls, 'room_id'));
        self::assertLessThanOrEqual(0.45, $walls[1]['confidence']);
        self::assertStringContainsString('tetap dipertahankan', $walls[1]['reason']);
    }

    public function test_adjacent_rooms_keep_two_rows_for_the_same_shared_segment(): void
    {
        $builder = new RoomPerimeterWallBuilder();
        $walls = $builder->build([
            ['id' => 1, 'x' => 10, 'y' => 10, 'width' => 20, 'height' => 20],
            ['id' => 2, 'x' => 30, 'y' => 10, 'width' => 20, 'height' => 20],
        ]);

        $deduplicated = $builder->deduplicate($walls);
        $shared = array_values(array_filter($deduplicated, static function (array $wall): bool {
            return abs((float) $wall['x1'] - 30) < 0.001
                && abs((float) $wall['x2'] - 30) < 0.001
                && abs(min((float) $wall['y1'], (float) $wall['y2']) - 10) < 0.001
                && abs(max((float) $wall['y1'], (float) $wall['y2']) - 30) < 0.001;
        }));

        self::assertCount(2, $shared);
        self::assertEqualsCanonicalizing([1, 2], array_column($shared, 'room_id'));
    }

    public function test_duplicates_for_same_room_are_removed_but_owner_is_preserved(): void
    {
        $builder = new RoomPerimeterWallBuilder();
        $sameRoom = [
            ['room_id' => 7, 'x1' => 5, 'y1' => 5, 'x2' => 20, 'y2' => 5, 'confidence' => 0.4],
            ['room_id' => 7, 'x1' => 20, 'y1' => 5, 'x2' => 5, 'y2' => 5, 'confidence' => 0.9],
        ];
        self::assertCount(1, $builder->deduplicate($sameRoom));

        $ownedAndUnowned = [
            ['room_id' => 7, 'x1' => 5, 'y1' => 5, 'x2' => 20, 'y2' => 5, 'confidence' => 0.4],
            ['room_id' => null, 'x1' => 5, 'y1' => 5, 'x2' => 20, 'y2' => 5, 'confidence' => 1.0],
        ];
        $result = $builder->deduplicate($ownedAndUnowned);
        self::assertCount(1, $result);
        self::assertSame(7, $result[0]['room_id']);
    }
    public function test_room_perimeter_can_be_built_inside_expanded_canvas_bounds(): void
    {
        $builder = new RoomPerimeterWallBuilder();
        $room = ['id' => 24, 'x' => 125, 'y' => 110, 'width' => 15, 'height' => 12];

        self::assertSame([], $builder->build([$room]));

        $walls = $builder->build([$room], [], 166.6667, 142.8571);

        self::assertCount(4, $walls);
        self::assertSame([24, 24, 24, 24], array_column($walls, 'room_id'));
        self::assertEquals([125.0, 110.0, 140.0, 110.0], [
            $walls[0]['x1'], $walls[0]['y1'], $walls[0]['x2'], $walls[0]['y2'],
        ]);
    }

}
