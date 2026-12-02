<?php

namespace Tests\Unit;

use App\Models\MapElement;
use App\Models\Room;
use App\Support\DigitalMapRoomMirrorResolver;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class DigitalMapRoomMirrorResolverTest extends TestCase
{
    public function test_a_matching_digital_room_hides_its_legacy_row(): void
    {
        $room = new Room(['map_id' => 3, 'x' => 10, 'y' => 20, 'width' => 15, 'height' => 10]);
        $room->id = 398;
        $element = new MapElement([
            'map_id' => 3, 'room_id' => 398, 'type' => 'room',
            'x' => 120, 'y' => 140, 'width' => 180, 'height' => 70,
        ]);
        $element->id = 901;

        $ids = DigitalMapRoomMirrorResolver::matchingRoomIds(
            new Collection([$room]), new Collection([$element])
        );

        $this->assertSame([398], $ids);
    }

    public function test_linked_room_ids_is_available_for_the_editor_view(): void
    {
        $room = new Room(['map_id' => 3, 'x' => 10, 'y' => 20, 'width' => 15, 'height' => 10]);
        $room->id = 398;
        $element = new MapElement([
            'map_id' => 3, 'room_id' => 398, 'type' => 'room',
            'x' => 120, 'y' => 140, 'width' => 180, 'height' => 70,
        ]);
        $element->id = 901;

        $ids = DigitalMapRoomMirrorResolver::linkedRoomIds(
            new Collection([$room]), new Collection([$element])
        );

        $this->assertSame([398], $ids);
    }

    public function test_a_misplaced_or_wrong_size_element_does_not_hide_the_legacy_room(): void
    {
        $room = new Room(['map_id' => 3, 'x' => 10, 'y' => 20, 'width' => 15, 'height' => 10]);
        $room->id = 398;
        $element = new MapElement([
            'map_id' => 3, 'room_id' => 398, 'type' => 'room',
            'x' => 700, 'y' => 450, 'width' => 70, 'height' => 35,
        ]);
        $element->id = 901;

        $ids = DigitalMapRoomMirrorResolver::matchingRoomIds(
            new Collection([$room]), new Collection([$element])
        );

        $this->assertSame([], $ids);
    }

    public function test_a_room_element_linked_to_another_map_never_suppresses_the_room(): void
    {
        $room = new Room(['map_id' => 3, 'x' => 10, 'y' => 20, 'width' => 15, 'height' => 10]);
        $room->id = 398;
        $element = new MapElement([
            'map_id' => 4, 'room_id' => 398, 'type' => 'room',
            'x' => 120, 'y' => 140, 'width' => 180, 'height' => 70,
        ]);
        $element->id = 901;

        $ids = DigitalMapRoomMirrorResolver::matchingRoomIds(
            new Collection([$room]), new Collection([$element])
        );

        $this->assertSame([], $ids);
    }
}
