<?php

namespace Tests\Unit;

use App\Support\OpeningWallRecommendationBuilder;
use PHPUnit\Framework\TestCase;

class OpeningWallRecommendationBuilderTest extends TestCase
{
    public function test_floor_two_room_prefers_a_coincident_wall_pair_owned_by_floor_one_room(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Lantai 1', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang Lantai 2', 'floor' => 'LT.2', 'x' => 10, 'y' => 0, 'w' => 20, 'h' => 10, 'requires_door' => true],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'top', 'x1' => 10, 'y1' => 10.2, 'x2' => 30, 'y2' => 10.2],
            ['id' => 21, 'room_id' => 2, 'side' => 'bottom', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);

        self::assertCount(1, $result);
        self::assertSame(2, $result[0]['room_id']);
        self::assertSame(21, $result[0]['wall_id']);
        self::assertSame(1, $result[0]['support_room_id']);
        self::assertSame(11, $result[0]['support_wall_id']);
        self::assertSame('floor2_double_wall', $result[0]['recommendation_kind']);
        self::assertEqualsWithDelta(20.0, $result[0]['x'], 0.001);
        self::assertEqualsWithDelta(10.0, $result[0]['y'], 0.001);
        self::assertSame('geometry_recommendation_not_visual_detection', $result[0]['visual_evidence_status']);
        self::assertStringContainsString('Wall milik Room lantai 2 (#21)', $result[0]['reason']);
        self::assertStringContainsString('Room #1, Wall #11', $result[0]['reason']);
    }


    public function test_floor_two_room_does_not_use_parking_as_a_supporting_room(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Komputer', 'floor' => 'Lantai 2', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => true],
            ['id' => 2, 'name' => 'PARKIR MOBIL', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => null],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'top', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
            ['id' => 21, 'room_id' => 2, 'side' => 'top', 'x1' => 10, 'y1' => 10.2, 'x2' => 30, 'y2' => 10.2],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_non_floor_two_room_uses_its_own_perimeter_wall_near_a_parallel_outer_wall(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Kelas', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang Tetangga', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 5, 'w' => 20, 'h' => 3, 'requires_door' => false],
        ];
        $walls = [
            ['id' => 101, 'room_id' => 1, 'side' => 'top', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
            ['id' => 201, 'room_id' => 2, 'side' => 'bottom', 'x1' => 10, 'y1' => 8, 'x2' => 30, 'y2' => 8],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);
        $candidate = array_values(array_filter($result, static fn (array $item): bool => $item['room_id'] === 1));

        self::assertCount(1, $candidate);
        self::assertSame(101, $candidate[0]['wall_id']);
        self::assertSame('top', $candidate[0]['side']);
        self::assertSame('nearby_outer_wall', $candidate[0]['recommendation_kind']);
        self::assertEqualsWithDelta(10.0, $candidate[0]['y'], 0.001);
        self::assertStringContainsString('Wall tetangga', $candidate[0]['reason']);
    }

    public function test_non_floor_two_room_can_use_a_nearby_offset_wall_from_another_floor(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Kelas', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang Kelas LT2', 'floor' => 'Lantai 2', 'x' => 10, 'y' => 27, 'w' => 20, 'h' => 5, 'requires_door' => false],
        ];
        $walls = [
            ['id' => 101, 'room_id' => 1, 'side' => 'bottom', 'x1' => 10, 'y1' => 25, 'x2' => 30, 'y2' => 25],
            ['id' => 201, 'room_id' => 2, 'side' => 'top', 'x1' => 10, 'y1' => 27, 'x2' => 30, 'y2' => 27],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);
        $candidate = array_values(array_filter($result, static fn (array $item): bool => $item['room_id'] === 1));

        self::assertCount(1, $candidate);
        self::assertSame(101, $candidate[0]['wall_id']);
        self::assertSame(2, $candidate[0]['support_room_id']);
        self::assertSame('Lantai 2', $candidate[0]['support_floor']);
        self::assertSame('nearby_outer_wall', $candidate[0]['recommendation_kind']);
        self::assertSame('bottom', $candidate[0]['side']);
        self::assertEqualsWithDelta(25.0, $candidate[0]['y'], 0.001);
    }

    public function test_non_floor_two_room_does_not_treat_a_coincident_same_floor_shared_edge_as_an_outer_wall(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Kelas', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang Sebelah', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 0, 'w' => 20, 'h' => 10, 'requires_door' => true],
        ];
        $walls = [
            ['id' => 101, 'room_id' => 1, 'side' => 'top', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
            ['id' => 201, 'room_id' => 2, 'side' => 'bottom', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);

        self::assertSame([], $result);
    }


    public function test_open_area_is_not_used_as_a_supporting_wall_for_a_room_door(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'R 2', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'Lapangan Basket', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 10, 'w' => 8, 'h' => 10, 'requires_door' => null],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'left', 'x1' => 10, 'y1' => 10, 'x2' => 10, 'y2' => 20],
            ['id' => 21, 'room_id' => 2, 'side' => 'right', 'x1' => 8, 'y1' => 10, 'x2' => 8, 'y2' => 20],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_both_rooms_can_receive_doors_when_they_face_the_same_corridor(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Koperasi', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'Lab Biologi', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 9, 'requires_door' => true],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'top', 'x1' => 0, 'y1' => 10, 'x2' => 10, 'y2' => 10],
            ['id' => 21, 'room_id' => 2, 'side' => 'bottom', 'x1' => 0, 'y1' => 9, 'x2' => 10, 'y2' => 9],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);

        self::assertCount(2, $result);
        self::assertSame([1, 2], array_column($result, 'room_id'));
    }

    public function test_four_sided_room_gets_one_default_door_when_no_support_wall_is_available(): void
    {
        $room = [
            'id' => 10,
            'name' => 'Ruang Kelas',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 10,
            'w' => 20,
            'h' => 15,
            'requires_door' => true,
        ];
        $walls = [
            ['id' => 101, 'room_id' => 10, 'side' => 'top', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
            ['id' => 102, 'room_id' => 10, 'side' => 'right', 'x1' => 30, 'y1' => 10, 'x2' => 30, 'y2' => 25],
            ['id' => 103, 'room_id' => 10, 'side' => 'bottom', 'x1' => 10, 'y1' => 25, 'x2' => 30, 'y2' => 25],
            ['id' => 104, 'room_id' => 10, 'side' => 'left', 'x1' => 10, 'y1' => 10, 'x2' => 10, 'y2' => 25],
        ];

        $builder = new OpeningWallRecommendationBuilder();
        $result = $builder->build([$room], $walls);

        self::assertCount(1, $result);
        self::assertSame(10, $result[0]['room_id']);
        self::assertSame('perimeter_default', $result[0]['recommendation_kind']);
        self::assertContains($result[0]['side'], ['top', 'right', 'bottom', 'left']);
        self::assertSame('room_wall_recommendation', $result[0]['source']);
        self::assertSame(1, $builder->diagnostics()['rooms_recommended_by_default_perimeter']);
        self::assertStringContainsString('hapus manual', $result[0]['reason']);
    }

    public function test_four_sided_room_is_included_even_when_old_requires_door_flag_is_false(): void
    {
        $room = [
            'id' => 20,
            'name' => 'Ruang Kegiatan',
            'floor' => 'Lantai 1',
            'x' => 0,
            'y' => 0,
            'w' => 12,
            'h' => 8,
            'requires_door' => false,
        ];
        $walls = [
            ['id' => 201, 'room_id' => 20, 'side' => 'top', 'x1' => 0, 'y1' => 0, 'x2' => 12, 'y2' => 0],
            ['id' => 202, 'room_id' => 20, 'side' => 'right', 'x1' => 12, 'y1' => 0, 'x2' => 12, 'y2' => 8],
            ['id' => 203, 'room_id' => 20, 'side' => 'bottom', 'x1' => 0, 'y1' => 8, 'x2' => 12, 'y2' => 8],
            ['id' => 204, 'room_id' => 20, 'side' => 'left', 'x1' => 0, 'y1' => 0, 'x2' => 0, 'y2' => 8],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build([$room], $walls);

        self::assertCount(1, $result);
        self::assertSame(20, $result[0]['room_id']);
    }

    public function test_all_four_sided_rooms_receive_one_candidate_even_without_a_double_wall_pair(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang A', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang B', 'floor' => 'Lantai 2', 'x' => 20, 'y' => 0, 'w' => 10, 'h' => 10, 'requires_door' => true],
        ];
        $walls = [];
        foreach ($rooms as $room) {
            $id = $room['id'] * 10;
            $x = $room['x'];
            $y = $room['y'];
            $w = $room['w'];
            $h = $room['h'];
            $walls = array_merge($walls, [
                ['id' => $id + 1, 'room_id' => $room['id'], 'side' => 'top', 'x1' => $x, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y],
                ['id' => $id + 2, 'room_id' => $room['id'], 'side' => 'right', 'x1' => $x + $w, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y + $h],
                ['id' => $id + 3, 'room_id' => $room['id'], 'side' => 'bottom', 'x1' => $x, 'y1' => $y + $h, 'x2' => $x + $w, 'y2' => $y + $h],
                ['id' => $id + 4, 'room_id' => $room['id'], 'side' => 'left', 'x1' => $x, 'y1' => $y, 'x2' => $x, 'y2' => $y + $h],
            ]);
        }

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);

        self::assertCount(2, $result);
        self::assertSame([1, 2], array_column($result, 'room_id'));
    }

    public function test_sixty_one_rooms_with_four_perimeter_walls_each_receive_sixty_one_candidates(): void
    {
        $rooms = [];
        $walls = [];
        for ($index = 0; $index < 61; $index++) {
            $roomId = $index + 1;
            $x = $index * 30.0;
            $y = 10.0;
            $w = 10.0;
            $h = 8.0;
            $rooms[] = [
                'id' => $roomId,
                'name' => 'Ruang ' . $roomId,
                'floor' => $index % 2 === 0 ? 'Lantai 1' : 'Lantai 2',
                'x' => $x,
                'y' => $y,
                'w' => $w,
                'h' => $h,
                'requires_door' => true,
            ];
            $wallId = $roomId * 10;
            $walls = array_merge($walls, [
                ['id' => $wallId + 1, 'room_id' => $roomId, 'side' => 'top', 'x1' => $x, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y],
                ['id' => $wallId + 2, 'room_id' => $roomId, 'side' => 'right', 'x1' => $x + $w, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y + $h],
                ['id' => $wallId + 3, 'room_id' => $roomId, 'side' => 'bottom', 'x1' => $x, 'y1' => $y + $h, 'x2' => $x + $w, 'y2' => $y + $h],
                ['id' => $wallId + 4, 'room_id' => $roomId, 'side' => 'left', 'x1' => $x, 'y1' => $y, 'x2' => $x, 'y2' => $y + $h],
            ]);
        }

        $builder = new OpeningWallRecommendationBuilder();
        $result = $builder->build($rooms, $walls);
        $diagnostics = $builder->diagnostics();

        self::assertCount(61, $result);
        self::assertSame(61, $diagnostics['rooms_requiring_door']);
        self::assertSame(61, $diagnostics['rooms_with_four_sided_perimeter']);
        self::assertSame(61, $diagnostics['rooms_recommended_final']);
        self::assertSame(0, $diagnostics['rooms_requiring_door_without_recommendation']);
    }

    public function test_wc_is_not_recommended_toward_another_wc_room(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'WC', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'WC', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 9, 'requires_door' => true],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'top', 'x1' => 0, 'y1' => 10, 'x2' => 10, 'y2' => 10],
            ['id' => 21, 'room_id' => 2, 'side' => 'bottom', 'x1' => 0, 'y1' => 9, 'x2' => 10, 'y2' => 9],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_gate_can_still_support_a_guard_post_door_recommendation(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'POS SATPAM', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'GERBANG PINTU BARAT', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 10, 'w' => 8, 'h' => 10, 'requires_door' => null],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'left', 'x1' => 10, 'y1' => 10, 'x2' => 10, 'y2' => 20],
            ['id' => 21, 'room_id' => 2, 'side' => 'right', 'x1' => 8, 'y1' => 10, 'x2' => 8, 'y2' => 20],
        ];

        $result = (new OpeningWallRecommendationBuilder())->build($rooms, $walls);

        self::assertCount(1, $result);
        self::assertSame(1, $result[0]['room_id']);
        self::assertSame(2, $result[0]['support_room_id']);
    }

    public function test_explicitly_excluded_and_open_area_rooms_are_not_recommended(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Lapangan Basket', 'floor' => 'LT.1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => null],
            ['id' => 2, 'name' => 'Ruang Rapat', 'floor' => 'LT.1', 'x' => 40, 'y' => 10, 'w' => 20, 'h' => 15, 'requires_door' => false],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'top', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
            ['id' => 12, 'room_id' => 2, 'side' => 'top', 'x1' => 40, 'y1' => 10, 'x2' => 60, 'y2' => 10],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_floor_two_pair_rejects_parallel_walls_that_face_the_same_direction(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Lantai 1', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 0, 'w' => 20, 'h' => 10.2, 'requires_door' => true],
            ['id' => 2, 'name' => 'Ruang Lantai 2', 'floor' => 'Lantai 2', 'x' => 10, 'y' => 0, 'w' => 20, 'h' => 10, 'requires_door' => true],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'bottom', 'x1' => 10, 'y1' => 10.2, 'x2' => 30, 'y2' => 10.2],
            ['id' => 21, 'room_id' => 2, 'side' => 'bottom', 'x1' => 10, 'y1' => 10, 'x2' => 30, 'y2' => 10],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_gate_support_is_only_allowed_for_an_entrance_related_room(): void
    {
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Kelas', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
            ['id' => 2, 'name' => 'GERBANG PINTU BARAT', 'floor' => 'Lantai 1', 'x' => 0, 'y' => 10, 'w' => 8, 'h' => 10, 'requires_door' => null],
        ];
        $walls = [
            ['id' => 11, 'room_id' => 1, 'side' => 'left', 'x1' => 10, 'y1' => 10, 'x2' => 10, 'y2' => 20],
            ['id' => 21, 'room_id' => 2, 'side' => 'right', 'x1' => 8, 'y1' => 10, 'x2' => 8, 'y2' => 20],
        ];

        self::assertSame([], (new OpeningWallRecommendationBuilder())->build($rooms, $walls));
    }

    public function test_diagnostics_report_rooms_that_have_no_usable_recommendation(): void
    {
        $builder = new OpeningWallRecommendationBuilder();
        $rooms = [
            ['id' => 1, 'name' => 'Ruang Tanpa Wall', 'floor' => 'Lantai 1', 'x' => 10, 'y' => 10, 'w' => 10, 'h' => 10, 'requires_door' => true],
        ];

        self::assertSame([], $builder->build($rooms, []));
        $diagnostics = $builder->diagnostics();

        self::assertSame(1, $diagnostics['rooms_requiring_door']);
        self::assertSame(1, $diagnostics['rooms_without_owned_walls']);
        self::assertSame('no_owned_walls', $diagnostics['rooms_without_recommendation'][0]['reason']);
    }

}
