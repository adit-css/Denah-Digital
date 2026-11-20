<?php

namespace Tests\Feature;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\Wall;
use App\Support\AiWallMapElementSynchronizer;
use App\Support\RoomGeometrySynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiWallMapElementSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_managed_wall_mirror_is_repaired_from_the_rooms_wall_record_without_resizing(): void
    {
        $map = Map::create(['name' => 'Denah Sinkronisasi']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 2',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);
        $wall = Wall::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'x1' => 10,
            'y1' => 20,
            'x2' => 30,
            'y2' => 20,
            'type' => 'room',
            'side' => 'top',
        ]);
        $mirror = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[145, 155], [380, 166]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $wall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);
        $manualWall = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 2',
            'points' => [[150, 150], [150, 220]],
            'metadata' => ['note' => 'manual keep'],
        ]);

        $result = app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        $mirror->refresh();
        $manualWall->refresh();

        $this->assertEquals([[120, 140], [360, 140]], $mirror->points);
        $this->assertSame('Lantai 2', $mirror->floor);
        $this->assertSame($room->id, $mirror->room_id);
        $this->assertEquals([[150, 150], [150, 220]], $manualWall->points);
        $this->assertSame(['created' => 0, 'updated' => 1, 'removed_stale' => 0, 'removed_duplicates' => 0, 'synchronized' => 1], $result);
    }

    public function test_existing_digital_room_geometry_is_repaired_from_rooms_without_moving_ai_walls_twice(): void
    {
        $map = Map::create(['name' => 'Denah Koreksi Geometri']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);
        $roomElement = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 180,
            'y' => 175,
            'width' => 360,
            'height' => 140,
        ]);
        $wall = Wall::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'x1' => 10,
            'y1' => 20,
            'x2' => 30,
            'y2' => 20,
            'type' => 'room',
            'side' => 'top',
        ]);
        $aiMirror = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[240, 210], [480, 210]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $wall->id,
            ],
        ]);
        $manualWall = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[210, 210], [450, 210]],
        ]);

        $result = app(RoomGeometrySynchronizer::class)->alignDigitalRoomElementsToRooms($map);
        app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        $roomElement->refresh();
        $aiMirror->refresh();
        $manualWall->refresh();

        $this->assertSame(1, $result['updated_rooms']);
        $this->assertEquals([120.0, 140.0, 240.0, 70.0], [
            (float) $roomElement->x,
            (float) $roomElement->y,
            (float) $roomElement->width,
            (float) $roomElement->height,
        ]);
        $this->assertEquals([[120, 140], [360, 140]], $aiMirror->points);
        $this->assertEquals([[140, 157.5], [300, 157.5]], $manualWall->points);
    }

    public function test_stale_ai_mirror_is_removed_but_manual_wall_is_preserved(): void
    {
        $map = Map::create(['name' => 'Denah Sinkronisasi']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);
        $staleMirror = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[120, 140], [360, 140]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => 99999,
            ],
        ]);
        $manualWall = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[200, 200], [200, 250]],
        ]);

        $result = app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

        $this->assertDatabaseMissing('map_elements', ['id' => $staleMirror->id]);
        $this->assertDatabaseHas('map_elements', ['id' => $manualWall->id]);
        $this->assertSame(1, $result['removed_stale']);
    }
}
