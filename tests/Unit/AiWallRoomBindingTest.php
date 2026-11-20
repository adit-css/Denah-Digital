<?php

namespace Tests\Unit;

use App\Models\Room;
use App\Support\RoomPerimeterWallBuilder;
use App\Support\RoomWallOwnershipResolver;
use App\Models\MapElement;
use App\Support\RoomWallVisualDeduplicator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class AiWallRoomBindingTest extends TestCase
{
    public function test_ai_wall_perimeter_builder_assigns_all_four_sides_to_their_room(): void
    {
        $room = $this->room(41, 'R 1', 10, 20, 15, 12, 'Lantai 1');
        $walls = (new RoomPerimeterWallBuilder())->build(new Collection([$room]));

        $this->assertCount(4, $walls);
        $this->assertSame([41, 41, 41, 41], array_column($walls, 'room_id'));
        $this->assertSame(['top', 'right', 'bottom', 'left'], array_column($walls, 'side'));
        $this->assertSame([10.0, 20.0, 25.0, 20.0], [
            $walls[0]['x1'], $walls[0]['y1'], $walls[0]['x2'], $walls[0]['y2'],
        ]);
    }

    public function test_shared_room_edges_remain_two_independently_owned_wall_records(): void
    {
        $left = $this->room(41, 'R 1', 10, 20, 15, 12);
        $right = $this->room(42, 'R 2', 25, 20, 12, 12);
        $walls = (new RoomPerimeterWallBuilder())->build(new Collection([$left, $right]));

        $this->assertCount(8, $walls);
        $shared = array_values(array_filter($walls, static fn (array $wall): bool =>
            ($wall['side'] === 'right' && $wall['room_id'] === 41)
            || ($wall['side'] === 'left' && $wall['room_id'] === 42)
        ));
        $this->assertCount(2, $shared);
        $this->assertSame([41, 42], array_column($shared, 'room_id'));
    }

    public function test_extra_wall_is_assigned_only_to_one_unique_room(): void
    {
        $one = $this->room(41, 'R 1', 10, 10, 20, 20);
        $two = $this->room(42, 'R 2', 50, 10, 20, 20);
        $resolver = new RoomWallOwnershipResolver();

        $owner = $resolver->resolveExtraOwner([
            'x1' => 15, 'y1' => 15, 'x2' => 25, 'y2' => 15,
        ], new Collection([$one, $two]));

        $this->assertNotNull($owner);
        $this->assertSame(41, (int) $owner->id);
    }

    public function test_legacy_editor_wall_inside_one_room_can_be_resolved_automatically(): void
    {
        $room = $this->room(41, 'R 1', 10, 10, 20, 20);
        $resolver = new RoomWallOwnershipResolver();

        $owner = $resolver->resolveCanvasPointsOwner(
            [[180, 105], [300, 105]],
            new Collection([$room]),
        );

        $this->assertNotNull($owner);
        $this->assertSame(41, (int) $owner->id);
    }

    public function test_extra_wall_spanning_multiple_room_areas_remains_unowned(): void
    {
        $one = $this->room(41, 'R 1', 10, 10, 20, 20);
        $two = $this->room(42, 'R 2', 10, 10, 20, 20);
        $resolver = new RoomWallOwnershipResolver();

        $owner = $resolver->resolveExtraOwner([
            'x1' => 12, 'y1' => 15, 'x2' => 28, 'y2' => 15,
        ], new Collection([$one, $two]));

        $this->assertNull($owner);
    }

    public function test_obsolete_room_box_walls_are_hidden_while_ai_and_manual_walls_remain_visible(): void
    {
        $legacyRoomBox = new MapElement([
            'type' => 'wall',
            'room_id' => null,
            'points' => [[100, 100], [300, 100], [300, 200], [100, 200]],
            'metadata' => ['source' => 'room_box', 'geometry' => 'polygon'],
        ]);
        $aiManagedWall = new MapElement([
            'type' => 'wall',
            'room_id' => 41,
            'points' => [[120, 140], [360, 140]],
            'metadata' => ['ai_wall_managed' => true, 'ai_wall_source' => 'room_perimeter'],
        ]);
        $manualWall = new MapElement([
            'type' => 'wall',
            'room_id' => 41,
            'points' => [[400, 140], [460, 140]],
            'metadata' => null,
        ]);
        $roomElement = new MapElement([
            'type' => 'room',
            'room_id' => 41,
            'points' => [[10, 10], [20, 20]],
        ]);

        $visible = (new RoomWallVisualDeduplicator())->forRendering(
            new Collection([$legacyRoomBox, $aiManagedWall, $manualWall, $roomElement])
        );

        $this->assertCount(3, $visible);
        $this->assertSame(['wall', 'wall', 'room'], $visible->pluck('type')->all());
        $this->assertSame([$aiManagedWall, $manualWall, $roomElement], $visible->all());
    }

    public function test_duplicate_ai_wall_visuals_are_hidden_but_shared_room_owners_are_preserved(): void
    {
        $one = new MapElement([
            'type' => 'wall', 'room_id' => 41,
            'points' => [[120, 140], [360, 140]],
            'metadata' => ['ai_wall_managed' => true],
        ]);
        $duplicate = new MapElement([
            'type' => 'wall', 'room_id' => 41,
            'points' => [[360, 140], [120, 140]],
            // Duplikat legacy tanpa metadata AI juga harus tidak digambar dua kali.
            'metadata' => [],
        ]);
        $sharedOwner = new MapElement([
            'type' => 'wall', 'room_id' => 42,
            'points' => [[120, 140], [360, 140]],
            'metadata' => ['ai_wall_managed' => true],
        ]);

        $visible = (new RoomWallVisualDeduplicator())->forRendering(
            new Collection([$one, $duplicate, $sharedOwner])
        );

        $this->assertCount(2, $visible);
        $this->assertSame([41, 42], $visible->pluck('room_id')->all());
    }

    private function room(int $id, string $name, float $x, float $y, float $width, float $height, string $floor = 'Lantai 1'): Room
    {
        $room = new Room();
        $room->id = $id;
        $room->name = $name;
        $room->x = $x;
        $room->y = $y;
        $room->width = $width;
        $room->height = $height;
        $room->floor = $floor;

        return $room;
    }
}
