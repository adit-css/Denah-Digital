<?php

namespace Tests\Feature;

use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use App\Models\User;
use App\Support\RoomGeometrySynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomGeometrySynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_attached_walls_doors_and_openings_follow_room_geometry_and_floor(): void
    {
        $map = Map::create(['name' => 'Denah Uji']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);

        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);

        $aiWall = Wall::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'x1' => 10,
            'y1' => 20,
            'x2' => 30,
            'y2' => 20,
            'type' => 'room',
            'side' => 'top',
        ]);

        $mapWall = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[120, 140], [360, 140]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $aiWall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);

        $door = Door::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'x1' => 12,
            'y1' => 20,
            'x2' => 28,
            'y2' => 20,
            'width' => 16,
            'type' => 'door',
        ]);

        $opening = Opening::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'wall_id' => $aiWall->id,
            'x' => 20,
            'y' => 20,
            'width' => 4,
            'height' => 2,
            'x1' => 18,
            'y1' => 20,
            'x2' => 22,
            'y2' => 20,
            'type' => 'door',
            'side' => 'top',
        ]);

        $counts = app(RoomGeometrySynchronizer::class)->transform($room, [
            'x' => 15,
            'y' => 25,
            'width' => 30,
            'height' => 20,
        ], 'Lantai 2');

        $room->refresh();
        $roomElement = $room->mapElements()->where('type', 'room')->firstOrFail();
        $mapWall->refresh();
        $aiWall->refresh();
        $door->refresh();
        $opening->refresh();

        $this->assertSame('Lantai 2', $room->floor);
        $this->assertSame('Lantai 2', $roomElement->floor);
        $this->assertEquals(180.0, (float) $roomElement->x);
        $this->assertEquals(175.0, (float) $roomElement->y);
        $this->assertSame('Lantai 2', $mapWall->floor);
        $this->assertEquals([[180, 175], [540, 175]], $mapWall->points);

        $this->assertEquals(15.0, (float) $aiWall->x1);
        $this->assertEquals(25.0, (float) $aiWall->y1);
        $this->assertEquals(45.0, (float) $aiWall->x2);
        $this->assertEquals(25.0, (float) $aiWall->y2);

        $this->assertEquals(18.0, (float) $door->x1);
        $this->assertEquals(25.0, (float) $door->y1);
        $this->assertEquals(42.0, (float) $door->x2);
        $this->assertEquals(24.0, (float) $door->width);

        $this->assertEquals(30.0, (float) $opening->x);
        $this->assertEquals(25.0, (float) $opening->y);
        $this->assertEquals(6.0, (float) $opening->width);
        $this->assertEquals(4.0, (float) $opening->height);
        $this->assertEquals(27.0, (float) $opening->x1);
        $this->assertEquals(33.0, (float) $opening->x2);

        $this->assertSame([
            'ai_walls' => 1,
            'map_walls' => 1,
            'map_elements' => 1,
            'openings' => 1,
            'doors' => 1,
        ], $counts);
    }

    public function test_opening_attached_to_room_wall_by_wall_id_moves_even_when_opening_room_id_is_null(): void
    {
        $map = Map::create(['name' => 'Denah Opening Lewat Wall']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji Opening',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);

        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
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

        $opening = Opening::create([
            'map_id' => $map->id,
            'room_id' => null,
            'wall_id' => $wall->id,
            'x' => 20,
            'y' => 20,
            'width' => 4,
            'height' => 2,
            'x1' => 18,
            'y1' => 20,
            'x2' => 22,
            'y2' => 20,
            'type' => 'door',
            'side' => 'top',
        ]);

        $counts = app(RoomGeometrySynchronizer::class)->transform($room, [
            'x' => 15,
            'y' => 25,
            'width' => 30,
            'height' => 20,
        ], 'Lantai 1');

        $opening->refresh();
        $this->assertNull($opening->room_id);
        $this->assertSame($wall->id, $opening->wall_id);
        $this->assertEquals(30.0, (float) $opening->x);
        $this->assertEquals(25.0, (float) $opening->y);
        $this->assertEquals(6.0, (float) $opening->width);
        $this->assertEquals(4.0, (float) $opening->height);
        $this->assertEquals(27.0, (float) $opening->x1);
        $this->assertEquals(33.0, (float) $opening->x2);
        $this->assertSame(1, $counts['openings']);
    }

    public function test_room_owned_green_facility_elements_are_auto_bound_and_follow_room(): void
    {
        $map = Map::create(['name' => 'Denah Fasilitas']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Komputer',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);

        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);

        $facility = MapElement::create([
            'map_id' => $map->id,
            'room_id' => null,
            'type' => 'facility',
            'name' => 'Meja Komputer',
            'floor' => 'Lantai 1',
            'x' => 180,
            'y' => 160,
            'width' => 40,
            'height' => 20,
            'metadata' => ['design' => 'computer-lab'],
        ]);

        $counts = app(RoomGeometrySynchronizer::class)->transform($room, [
            'x' => 15,
            'y' => 25,
            'width' => 30,
            'height' => 20,
        ], 'Lantai 2');

        $facility->refresh();
        $this->assertSame($room->id, $facility->room_id);
        $this->assertSame('Lantai 2', $facility->floor);
        $this->assertEquals(270.0, (float) $facility->x);
        $this->assertEquals(215.0, (float) $facility->y);
        $this->assertEquals(60.0, (float) $facility->width);
        $this->assertEquals(40.0, (float) $facility->height);
        $this->assertSame(1, $counts['map_elements']);
    }

    public function test_legacy_area_polygon_follows_room_and_wrong_facility_owner_is_corrected_by_geometry(): void
    {
        $map = Map::create(['name' => 'Denah Relasi Visual']);
        $roomA = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang A', 'floor' => 'Lantai 1',
            'x' => 10, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);
        $roomB = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang B', 'floor' => 'Lantai 2',
            'x' => 50, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);

        foreach ([[$roomA, 120], [$roomB, 600]] as [$room, $x]) {
            MapElement::create([
                'map_id' => $map->id, 'room_id' => $room->id, 'type' => 'room',
                'name' => $room->name, 'floor' => $room->floor,
                'x' => $x, 'y' => 140, 'width' => 240, 'height' => 70,
            ]);
        }

        $area = MapElement::create([
            'map_id' => $map->id, 'room_id' => $roomA->id, 'type' => 'area',
            'floor' => 'Lantai 1',
            'points' => [[150, 150], [250, 150], [250, 180], [150, 180]],
        ]);
        $misboundFacility = MapElement::create([
            'map_id' => $map->id, 'room_id' => $roomA->id, 'type' => 'facility',
            'name' => 'Fasilitas Ruang B', 'floor' => 'Lantai 1',
            'x' => 650, 'y' => 160, 'width' => 50, 'height' => 20,
        ]);

        app(RoomGeometrySynchronizer::class)->transform($roomA, [
            'x' => 15, 'y' => 25, 'width' => 30, 'height' => 20,
        ], 'Lantai 2');

        $area->refresh();
        $misboundFacility->refresh();
        $this->assertSame('Lantai 2', $area->floor);
        $this->assertSame([[225, 195], [375, 195], [375, 255], [225, 255]], $area->points);

        // Elemen yang sudah salah diikat ke A, tetapi secara geometri jelas
        // berada di B, dikoreksi sebelum transformasi A dijalankan.
        $this->assertSame($roomB->id, $misboundFacility->room_id);
        $this->assertSame('Lantai 2', $misboundFacility->floor);
        $this->assertEquals(650.0, (float) $misboundFacility->x);
        $this->assertEquals(160.0, (float) $misboundFacility->y);
    }

    public function test_room_bound_facility_with_wrong_existing_room_id_is_reassigned_by_unique_geometry(): void
    {
        $map = Map::create(['name' => 'Denah Koreksi Relasi']);
        $roomA = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang A', 'floor' => 'Lantai 1',
            'x' => 10, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);
        $roomB = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang B', 'floor' => 'Lantai 2',
            'x' => 50, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);

        foreach ([[$roomA, 120], [$roomB, 600]] as [$room, $x]) {
            MapElement::create([
                'map_id' => $map->id, 'room_id' => $room->id, 'type' => 'room',
                'name' => $room->name, 'floor' => $room->floor,
                'x' => $x, 'y' => 140, 'width' => 240, 'height' => 70,
            ]);
        }

        $facility = MapElement::create([
            'map_id' => $map->id, 'room_id' => $roomA->id, 'type' => 'facility',
            'name' => 'Fasilitas Ruang B', 'floor' => 'Lantai 1',
            'x' => 650, 'y' => 160, 'width' => 50, 'height' => 20,
        ]);

        app(RoomGeometrySynchronizer::class)->transform($roomA, [
            'x' => 12, 'y' => 22, 'width' => 20, 'height' => 10,
        ], 'Lantai 1');

        $facility->refresh();
        $this->assertSame($roomB->id, $facility->room_id);
        $this->assertSame('Lantai 2', $facility->floor);
        $this->assertEquals(650.0, (float) $facility->x);
        $this->assertEquals(160.0, (float) $facility->y);
    }

    public function test_legacy_facility_with_small_visual_offset_is_bound_to_its_unique_room(): void
    {
        $map = Map::create(['name' => 'Denah Visual Offset']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Multimedia',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);

        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);

        // Artwork facility sedikit melewati tepi Room, tetapi pusat dan
        // mayoritas areanya masih jelas berada di dalam Room yang sama.
        $facility = MapElement::create([
            'map_id' => $map->id,
            'room_id' => null,
            'type' => 'facility',
            'name' => 'Meja Multimedia',
            'floor' => 'Lantai 1',
            'x' => 220,
            'y' => 132,
            'width' => 40,
            'height' => 40,
        ]);

        app(\App\Support\RoomAuxiliaryElementBinder::class)->bindForMap($map);

        $facility->refresh();
        $this->assertSame($room->id, $facility->room_id);
        $this->assertSame('Lantai 1', $facility->floor);
    }

    public function test_ai_perimeter_wall_sync_key_recovers_owner_even_on_shared_room_edge(): void
    {
        $map = Map::create(['name' => 'Denah Shared Perimeter']);
        $room = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang A', 'floor' => 'Lantai 1',
            'x' => 10, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);
        Room::create([
            'map_id' => $map->id, 'name' => 'Ruang B', 'floor' => 'Lantai 1',
            'x' => 30, 'y' => 20, 'width' => 20, 'height' => 10,
        ]);
        MapElement::create([
            'map_id' => $map->id, 'room_id' => $room->id, 'type' => 'room',
            'name' => $room->name, 'floor' => 'Lantai 1',
            'x' => 120, 'y' => 140, 'width' => 240, 'height' => 70,
        ]);

        // Sisi kanan adalah shared edge dengan Room B. Geometri saja ambigu,
        // tetapi AI sync key menyimpan pemilik sisi yang sebenarnya.
        $rightWall = Wall::create([
            'map_id' => $map->id, 'room_id' => $room->id,
            'x1' => 30, 'y1' => 20, 'x2' => 30, 'y2' => 30,
            'type' => 'room', 'side' => 'right',
        ]);
        $wallElement = MapElement::create([
            'map_id' => $map->id, 'room_id' => null, 'type' => 'wall',
            'floor' => 'Lantai 1', 'points' => [[355, 139], [355, 209]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:right",
                'ai_wall_id' => $rightWall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);

        $counts = app(RoomGeometrySynchronizer::class)->transform($room, [
            'x' => 15, 'y' => 25, 'width' => 30, 'height' => 20,
        ], 'Lantai 2');

        $wallElement->refresh();
        $this->assertSame($room->id, $wallElement->room_id);
        $this->assertSame('Lantai 2', $wallElement->floor);
        $this->assertEquals([[540, 175], [540, 315]], $wallElement->points);
        $this->assertSame(1, $counts['map_walls']);
        $this->assertSame(1, $counts['map_elements']);
    }

    public function test_room_index_json_update_syncs_walls_and_returns_live_broadcast_payload(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Live Sync']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Live',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);

        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);
        $wall = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[120, 140], [360, 140]],
            'metadata' => ['ai_wall_managed' => true],
        ]);

        $response = $this->actingAs($admin)->putJson(
            route('admin.maps.rooms.update', [$map, $room]),
            [
                'name' => 'Ruang Live',
                'code' => 'R1',
                'floor' => 'Lantai 2',
                'function' => 'Ruang Kelas',
                'capacity' => null,
                'description' => '',
                'facilities_text' => '',
                'x' => 15,
                'y' => 25,
                'width' => 30,
                'height' => 20,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mapId', $map->id)
            ->assertJsonPath('room.id', $room->id)
            ->assertJsonPath('room.floor', 'Lantai 2')
            ->assertJsonPath('roomElement.floor', 'Lantai 2')
            ->assertJsonPath('syncedElements.0.type', 'wall')
            ->assertJsonPath('syncedElements.0.floor', 'Lantai 2');

        $room->refresh();
        $wall->refresh();
        $this->assertEquals(15.0, (float) $room->x);
        $this->assertSame('Lantai 2', $room->floor);
        $this->assertSame('Lantai 2', $wall->floor);
        $this->assertEquals([[180, 175], [540, 175]], $wall->points);
    }

}
