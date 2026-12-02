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

    public function test_field_facility_artwork_snaps_to_room_bounds_when_room_moves_or_resizes(): void
    {
        $map = Map::create(['name' => 'Denah Lapangan Upacara']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'LAPANGAN UPACARA',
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

        $field = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'LAPANGAN UPACARA',
            'floor' => 'Lantai 1',
            // Simulasikan offset/ukuran lama yang membuat desain lepas dari Room.
            'x' => 155,
            'y' => 152,
            'width' => 265,
            'height' => 92,
            'metadata' => ['design' => 'field', 'design_rotation' => 90],
        ]);

        $basketball = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'LAPANGAN BASKET',
            'floor' => 'Lantai 1',
            'x' => 130,
            'y' => 150,
            'width' => 180,
            'height' => 100,
            'metadata' => ['design' => 'basketball'],
        ]);

        app(RoomGeometrySynchronizer::class)->transform($room, [
            'x' => 15,
            'y' => 25,
            'width' => 30,
            'height' => 20,
        ], 'Lantai 1');

        $field->refresh();
        $basketball->refresh();
        foreach ([$field, $basketball] as $artwork) {
            $this->assertEquals(180.0, (float) $artwork->x);
            $this->assertEquals(175.0, (float) $artwork->y);
            $this->assertEquals(360.0, (float) $artwork->width);
            $this->assertEquals(140.0, (float) $artwork->height);
        }
        $this->assertSame(90, (int) data_get($field->metadata, 'design_rotation'));
    }

    public function test_digital_map_load_realigns_detached_field_artwork_even_when_room_bounds_are_already_correct(): void
    {
        $map = Map::create(['name' => 'Denah Perbaikan Artwork Saat Dibuka']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'LAPANGAN UPACARA',
            'floor' => 'Lantai 1',
            'x' => 77.8791,
            'y' => 21.0897,
            'width' => 16.4,
            'height' => 58.3,
        ]);

        $roomElement = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 934.5492,
            'y' => 147.6279,
            'width' => 196.8,
            'height' => 408.1,
        ]);

        // Simulate the exact detached state: Room bounds are already correct,
        // but its full-field artwork was left hundreds of canvas units away.
        $field = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'LAPANGAN UPACARA',
            'floor' => 'Lantai 1',
            'x' => 535.0,
            'y' => 171.0,
            'width' => 196.8,
            'height' => 408.1,
            'metadata' => ['design' => 'field', 'design_rotation' => 0, 'show_label' => true],
        ]);

        // Ordinary facilities must retain their own internal footprint.
        $garden = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'TAMAN ANGGREK',
            'floor' => 'Lantai 1',
            'x' => 956.2098,
            'y' => 296.6476,
            'width' => 34.8,
            'height' => 219.8,
            'metadata' => ['design' => 'garden-pond'],
        ]);

        $result = app(RoomGeometrySynchronizer::class)->alignDigitalRoomElementsToRooms($map);

        $roomElement->refresh();
        $field->refresh();
        $garden->refresh();

        $expected = [934.5492, 147.6279, 196.8, 408.1];
        $this->assertEquals($expected, [
            (float) $field->x,
            (float) $field->y,
            (float) $field->width,
            (float) $field->height,
        ]);
        $this->assertEquals([
            (float) $roomElement->x,
            (float) $roomElement->y,
            (float) $roomElement->width,
            (float) $roomElement->height,
        ], [
            (float) $field->x,
            (float) $field->y,
            (float) $field->width,
            (float) $field->height,
        ]);
        $this->assertEquals([956.2098, 296.6476, 34.8, 219.8], [
            (float) $garden->x,
            (float) $garden->y,
            (float) $garden->width,
            (float) $garden->height,
        ]);
        $this->assertSame(0, $result['updated_rooms']);
    }

    public function test_sports_field_repair_migration_aligns_artwork_and_resets_rotation(): void
    {
        $map = Map::create(['name' => 'Denah Uji Migrasi Lapangan']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'LAPANGAN UPACARA',
            'floor' => 'Lantai 1',
            'x' => 78,
            'y' => 19,
            'width' => 16,
            'height' => 58,
        ]);

        $field = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'LAPANGAN UPACARA',
            'floor' => 'Lantai 1',
            'x' => 900,
            'y' => 100,
            'width' => 180,
            'height' => 300,
            'metadata' => ['design' => 'field', 'design_rotation' => 90, 'show_label' => true],
        ]);

        $basketball = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'LAPANGAN BASKET',
            'floor' => 'Lantai 1',
            'x' => 910,
            'y' => 110,
            'width' => 170,
            'height' => 290,
            'metadata' => ['design' => 'basketball', 'show_label' => true],
        ]);

        $migration = require database_path(
            'migrations/2026_11_23_000001_realign_sports_field_facilities_with_rooms.php'
        );
        $migration->up();

        $field->refresh();
        $basketball->refresh();

        foreach ([$field, $basketball] as $artwork) {
            $this->assertEquals(936.0, (float) $artwork->x);
            $this->assertEquals(133.0, (float) $artwork->y);
            $this->assertEquals(192.0, (float) $artwork->width);
            $this->assertEquals(406.0, (float) $artwork->height);
            $this->assertSame(true, (bool) data_get($artwork->metadata, 'show_label'));
        }

        $this->assertEquals(0.0, (float) data_get($field->metadata, 'design_rotation'));
    }

}
