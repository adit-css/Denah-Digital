<?php

namespace Tests\Feature;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\User;
use App\Models\Wall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalMapElementGeometrySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_resizing_a_room_in_digital_map_updates_the_room_and_canonical_ai_walls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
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
        $mirror = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'wall',
            'floor' => 'Lantai 1',
            'points' => [[150, 155], [380, 166]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $wall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);

        $response = $this->actingAs($admin)->putJson(
            route('admin.maps.digital.elements.update', [$map, $roomElement]),
            [
                'type' => 'room',
                'room_id' => $room->id,
                'floor' => 'Lantai 1',
                'x' => 180,
                'y' => 175,
                'width' => 360,
                'height' => 140,
                'metadata' => ['design' => 'classroom', 'design_rotation' => 90],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('element.metadata.design', 'classroom')
            ->assertJsonPath('room_sync.ai_walls', 1)
            ->assertJsonPath('synced_elements.0.points.0.0', 180)
            ->assertJsonPath('synced_elements.0.points.0.1', 175)
            ->assertJsonPath('synced_elements.0.points.1.0', 540)
            ->assertJsonPath('synced_elements.0.points.1.1', 175);

        $room->refresh();
        $roomElement->refresh();
        $wall->refresh();
        $mirror->refresh();

        $this->assertEquals(15.0, (float) $room->x);
        $this->assertEquals(25.0, (float) $room->y);
        $this->assertEquals(30.0, (float) $room->width);
        $this->assertEquals(20.0, (float) $room->height);
        $this->assertEquals([180.0, 175.0, 360.0, 140.0], [
            (float) $roomElement->x,
            (float) $roomElement->y,
            (float) $roomElement->width,
            (float) $roomElement->height,
        ]);
        $this->assertEquals([15.0, 25.0, 45.0, 25.0], [
            (float) $wall->x1,
            (float) $wall->y1,
            (float) $wall->x2,
            (float) $wall->y2,
        ]);
        $this->assertEquals([[180, 175], [540, 175]], $mirror->points);
    }

    public function test_creating_a_digital_room_geometry_updates_the_room_and_its_walls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Baru',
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
            'floor' => 'Lantai 2',
            'points' => [[120, 140], [360, 140]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $wall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('admin.maps.digital.elements.store', $map),
            [
                'type' => 'room',
                'room_id' => $room->id,
                'floor' => 'Lantai 2',
                'x' => 180,
                'y' => 175,
                'width' => 360,
                'height' => 140,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('element.type', 'room')
            ->assertJsonPath('synced_elements.0.points.0.0', 180)
            ->assertJsonPath('synced_elements.0.points.1.0', 540);

        $room->refresh();
        $wall->refresh();
        $mirror->refresh();

        $this->assertEquals([15.0, 25.0, 30.0, 20.0], [
            (float) $room->x,
            (float) $room->y,
            (float) $room->width,
            (float) $room->height,
        ]);
        $this->assertEquals([15.0, 25.0, 45.0, 25.0], [
            (float) $wall->x1,
            (float) $wall->y1,
            (float) $wall->x2,
            (float) $wall->y2,
        ]);
        $this->assertEquals([[180, 175], [540, 175]], $mirror->points);
    }

    public function test_editing_an_ai_wall_in_digital_map_updates_its_canonical_wall_record(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 1',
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
            'points' => [[120, 140], [360, 140]],
            'metadata' => [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => "room:{$room->id}:top",
                'ai_wall_id' => $wall->id,
                'ai_wall_source' => 'room_perimeter',
            ],
        ]);

        $response = $this->actingAs($admin)->putJson(
            route('admin.maps.digital.elements.update', [$map, $mirror]),
            [
                'type' => 'wall',
                'floor' => 'Lantai 1',
                'points' => [[150, 147], [390, 147]],
            ]
        );

        $response->assertOk();
        $wall->refresh();
        $mirror->refresh();

        $this->assertEquals([12.5, 21.0, 32.5, 21.0], [
            (float) $wall->x1,
            (float) $wall->y1,
            (float) $wall->x2,
            (float) $wall->y2,
        ]);
        $this->assertEquals([[150, 147], [390, 147]], $mirror->points);
    }
}
