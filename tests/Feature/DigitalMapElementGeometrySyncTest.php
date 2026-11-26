<?php

namespace Tests\Feature;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\User;
use App\Models\Wall;
use App\Support\RoomGeometrySynchronizer;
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

    public function test_renaming_a_room_updates_the_cached_digital_room_name_not_its_code(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Kelas',
            'code' => 'R1',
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
            'name' => 'R1',
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);

        $response = $this->actingAs($admin)->putJson(
            route('admin.maps.rooms.update', [$map, $room]),
            [
                'name' => '9.1',
                'code' => 'R1',
                'floor' => 'Lantai 1',
                'function' => 'Ruang Kelas',
                'capacity' => 32,
                'description' => 'Ruang kelas 9.1',
                'facilities_text' => 'Papan Tulis',
                'requires_door' => true,
            ]
        );

        $response->assertOk();
        $this->assertSame('9.1', $room->fresh()->name);
        $this->assertSame('9.1', $roomElement->fresh()->name);
    }

    public function test_moving_a_room_realigns_full_room_field_artwork_and_returns_its_authoritative_bounds(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Lapangan Uji',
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

        $artworks = [];
        foreach ([['field', 'Lapangan Upacara'], ['basketball', 'Lapangan Basket']] as [$design, $name]) {
            $artworks[] = MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'facility',
                'name' => $name,
                'floor' => 'Lantai 1',
                'x' => 700,
                'y' => 420,
                'width' => 150,
                'height' => 190,
                'metadata' => ['design' => $design],
            ]);
        }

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
            ]
        );

        $response->assertOk();
        $synced = collect($response->json('synced_elements'));
        $this->assertCount(2, $synced);
        $this->assertTrue($synced->every(fn (array $element): bool => $element['room_filling_artwork'] === true));

        foreach ($artworks as $artwork) {
            $artwork->refresh();
            $this->assertEquals([180.0, 175.0, 360.0, 140.0], [
                (float) $artwork->x,
                (float) $artwork->y,
                (float) $artwork->width,
                (float) $artwork->height,
            ]);
        }
    }

    public function test_public_map_uses_the_same_room_artwork_alignment_as_the_admin_editor(): void
    {
        $map = Map::create([
            'name' => 'Denah Publik',
            'is_active' => true,
        ]);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Lapangan Basket',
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
            'name' => 'Kode Lama',
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);
        $artwork = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'Lapangan Basket',
            'floor' => 'Lantai 1',
            'x' => 710,
            'y' => 420,
            'width' => 150,
            'height' => 190,
            'metadata' => ['design' => 'basketball'],
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Lapangan Basket')
            ->assertDontSee('Kode Lama');

        $artwork->refresh();
        $this->assertEquals([120.0, 140.0, 240.0, 70.0], [
            (float) $artwork->x,
            (float) $artwork->y,
            (float) $artwork->width,
            (float) $artwork->height,
        ]);
    }

    public function test_moving_a_legacy_room_returns_exact_bounds_for_full_room_artwork_on_fast_editor_save(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Lapangan Basket',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 10,
        ]);
        $artwork = MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'facility',
            'name' => 'Lapangan Basket',
            'floor' => 'Lantai 1',
            'x' => 700,
            'y' => 420,
            'width' => 150,
            'height' => 190,
            'metadata' => ['design' => 'basketball'],
        ]);

        $response = $this->actingAs($admin)->putJson(
            route('admin.maps.rooms.update', [$map, $room]),
            [
                'name' => 'Lapangan Basket',
                'floor' => 'Lantai 1',
                'function' => 'Lapangan Basket',
                'x' => 18,
                'y' => 25,
                'width' => 22,
                'height' => 12,
                'editor_fast_save' => true,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('syncedElements.0.room_filling_artwork', true)
            ->assertJsonPath('syncedElements.0.x', 216)
            ->assertJsonPath('syncedElements.0.y', 175)
            ->assertJsonPath('syncedElements.0.width', 264)
            ->assertJsonPath('syncedElements.0.height', 84);

        $artwork->refresh();
        $this->assertEquals([216.0, 175.0, 264.0, 84.0], [
            (float) $artwork->x,
            (float) $artwork->y,
            (float) $artwork->width,
            (float) $artwork->height,
        ]);
    }


    public function test_padmasana_artwork_and_legacy_duplicate_are_aligned_to_their_room(): void
    {
        $map = Map::create(['name' => 'Denah Padmasana']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'PADMA SANA',
            'floor' => 'Lantai 1',
            'x' => 90.6,
            'y' => 5.1,
            'width' => 5.4,
            'height' => 8.5,
        ]);
        MapElement::create([
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'name' => $room->name,
            'floor' => 'Lantai 1',
            'x' => 1087.2,
            'y' => 35.7,
            'width' => 64.8,
            'height' => 59.5,
        ]);

        $artworks = collect([
            MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'facility',
                'name' => 'PADMASANA',
                'floor' => 'Lantai 1',
                'x' => 1086,
                'y' => 35.7,
                'width' => 66,
                'height' => 59.5,
                'metadata' => ['design' => 'padmasana'],
            ]),
            MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'facility',
                'name' => 'PADMA SANA',
                'floor' => 'Lantai 1',
                'x' => 1086,
                'y' => 35.7,
                'width' => 66,
                'height' => 59.5,
                'metadata' => [],
            ]),
        ]);

        $result = app(RoomGeometrySynchronizer::class)->alignRoomArtworkToRooms($map);

        $this->assertSame(2, $result['updated']);
        foreach ($artworks as $artwork) {
            $artwork->refresh();
            $this->assertEquals([1087.2, 35.7, 64.8, 59.5], [
                (float) $artwork->x,
                (float) $artwork->y,
                (float) $artwork->width,
                (float) $artwork->height,
            ]);
        }

        // The fast Digital Map drag path must recognize both the named design
        // and the old duplicate row which has no metadata.design value.
        app(RoomGeometrySynchronizer::class)->transform($room->fresh(), [
            'x' => 91.1,
            'y' => 6.0,
            'width' => 5.4,
            'height' => 8.5,
        ], null, true);

        foreach ($artworks as $artwork) {
            $artwork->refresh();
            $this->assertEquals([1093.2, 42.0, 64.8, 59.5], [
                (float) $artwork->x,
                (float) $artwork->y,
                (float) $artwork->width,
                (float) $artwork->height,
            ]);
        }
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
    public function test_bulk_room_geometry_saves_all_rooms_and_history_in_one_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $rooms = [];

        foreach ([['Ruang A', 10.0], ['Ruang B', 40.0]] as [$name, $x]) {
            $room = Room::create([
                'map_id' => $map->id,
                'name' => $name,
                'floor' => 'Lantai 1',
                'x' => $x,
                'y' => 15,
                'width' => 20,
                'height' => 15,
            ]);
            MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'room',
                'name' => $room->name,
                'floor' => 'Lantai 1',
                'x' => $x * 12,
                'y' => 15 * 7,
                'width' => 20 * 12,
                'height' => 15 * 7,
            ]);
            MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'facility',
                'name' => 'Desain ' . $name,
                'floor' => 'Lantai 1',
                'x' => $x * 12 + 20,
                'y' => 15 * 7 + 10,
                'width' => 80,
                'height' => 50,
            ]);
            $wall = Wall::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'x1' => $x,
                'y1' => 15,
                'x2' => $x + 20,
                'y2' => 15,
                'type' => 'room',
                'side' => 'top',
            ]);
            MapElement::create([
                'map_id' => $map->id,
                'room_id' => $room->id,
                'type' => 'wall',
                'floor' => 'Lantai 1',
                'points' => [[$x * 12, 15 * 7], [($x + 20) * 12, 15 * 7]],
                'metadata' => [
                    'ai_wall_managed' => true,
                    'ai_wall_sync_key' => "room:{$room->id}:top",
                    'ai_wall_id' => $wall->id,
                    'ai_wall_source' => 'room_perimeter',
                ],
            ]);
            $rooms[] = $room;
        }

        $history = [
            'entries' => [[
                'kind' => 'multi-room-geometry',
                'rooms' => [
                    ['kind' => 'legacy-room-geometry', 'roomId' => $rooms[0]->id,
                        'before' => ['x' => 120, 'y' => 105, 'width' => 240, 'height' => 105],
                        'after' => ['x' => 180, 'y' => 140, 'width' => 240, 'height' => 105]],
                    ['kind' => 'legacy-room-geometry', 'roomId' => $rooms[1]->id,
                        'before' => ['x' => 480, 'y' => 105, 'width' => 240, 'height' => 105],
                        'after' => ['x' => 540, 'y' => 140, 'width' => 240, 'height' => 105]],
                ],
            ]],
            'index' => 0,
        ];

        $this->actingAs($admin)->putJson(route('admin.maps.digital.rooms.geometry-bulk', $map), [
            'rooms' => [
                ['id' => $rooms[0]->id, 'x' => 180, 'y' => 140, 'width' => 240, 'height' => 105],
                ['id' => $rooms[1]->id, 'x' => 540, 'y' => 140, 'width' => 240, 'height' => 105],
            ],
            'editor_history' => $history,
        ])->assertOk()
          ->assertJsonPath('success', true)
          ->assertJsonCount(2, 'rooms')
          ->assertJsonPath('editor_history_saved', true)
          ->assertJsonPath('rooms.0.synced_elements.0.type', 'facility')
          ->assertJsonPath('rooms.0.synced_elements.0.x', 200)
          ->assertJsonPath('rooms.0.synced_ai_walls.0.room_id', $rooms[0]->id);

        $rooms[0]->refresh();
        $rooms[1]->refresh();
        $this->assertEquals([15.0, 20.0], [(float) $rooms[0]->x, (float) $rooms[0]->y]);
        $this->assertEquals([45.0, 20.0], [(float) $rooms[1]->x, (float) $rooms[1]->y]);

        $firstFacility = MapElement::query()->where('room_id', $rooms[0]->id)->where('type', 'facility')->firstOrFail();
        $secondFacility = MapElement::query()->where('room_id', $rooms[1]->id)->where('type', 'facility')->firstOrFail();
        $this->assertEquals([200.0, 150.0], [(float) $firstFacility->x, (float) $firstFacility->y]);
        $this->assertEquals([560.0, 150.0], [(float) $secondFacility->x, (float) $secondFacility->y]);

        $firstWall = Wall::query()->where('room_id', $rooms[0]->id)->firstOrFail();
        $secondWall = Wall::query()->where('room_id', $rooms[1]->id)->firstOrFail();
        $this->assertEquals([15.0, 20.0, 35.0, 20.0], [
            (float) $firstWall->x1, (float) $firstWall->y1,
            (float) $firstWall->x2, (float) $firstWall->y2,
        ]);
        $this->assertEquals([45.0, 20.0, 65.0, 20.0], [
            (float) $secondWall->x1, (float) $secondWall->y1,
            (float) $secondWall->x2, (float) $secondWall->y2,
        ]);
        $firstWallMirror = MapElement::query()->where('room_id', $rooms[0]->id)->where('type', 'wall')->firstOrFail();
        $secondWallMirror = MapElement::query()->where('room_id', $rooms[1]->id)->where('type', 'wall')->firstOrFail();
        $this->assertEquals([[180.0, 140.0], [420.0, 140.0]], $firstWallMirror->points);
        $this->assertEquals([[540.0, 140.0], [780.0, 140.0]], $secondWallMirror->points);

        $this->assertDatabaseHas('digital_map_editor_states', [
            'map_id' => $map->id,
            'user_id' => $admin->id,
            'history_index' => 0,
        ]);
    }


    public function test_room_drag_reconciles_unbound_facility_and_returns_server_geometry_even_with_old_fast_flag(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Aula Uji',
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
            'name' => 'Nama lama',
            'floor' => 'Lantai 1',
            'x' => 120,
            'y' => 140,
            'width' => 240,
            'height' => 70,
        ]);
        // This represents an older design row which is visually inside the Room
        // but had no room_id. A full drag save must bind and move it atomically.
        $facility = MapElement::create([
            'map_id' => $map->id,
            'room_id' => null,
            'type' => 'facility',
            'name' => 'Desain Aula',
            'floor' => 'Lantai 1',
            'x' => 140,
            'y' => 150,
            'width' => 50,
            'height' => 40,
            'metadata' => ['design' => 'aula'],
        ]);
        $history = [
            'entries' => [[
                'kind' => 'room-geometry',
                'elementId' => (string) $roomElement->id,
                'before' => ['x' => 120, 'y' => 140, 'width' => 240, 'height' => 70],
                'after' => ['x' => 180, 'y' => 175, 'width' => 360, 'height' => 140],
            ]],
            'index' => 0,
        ];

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
                // Old clients may still submit this flag; it must not disable
                // the binding/reconciliation required for a correct Room move.
                'editor_fast_save' => true,
                'editor_history' => $history,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('editor_history_saved', true)
            ->assertJsonPath('synced_elements.0.id', $facility->id)
            ->assertJsonPath('synced_elements.0.room_id', $room->id)
            ->assertJsonPath('synced_elements.0.x', 210)
            ->assertJsonPath('synced_elements.0.y', 195)
            ->assertJsonPath('synced_elements.0.width', 75)
            ->assertJsonPath('synced_elements.0.height', 80);

        $room->refresh();
        $roomElement->refresh();
        $facility->refresh();

        $this->assertEquals([15.0, 25.0, 30.0, 20.0], [
            (float) $room->x,
            (float) $room->y,
            (float) $room->width,
            (float) $room->height,
        ]);
        $this->assertSame((int) $room->id, (int) $facility->room_id);
        $this->assertEquals([210.0, 195.0, 75.0, 80.0], [
            (float) $facility->x,
            (float) $facility->y,
            (float) $facility->width,
            (float) $facility->height,
        ]);
        $this->assertDatabaseHas('digital_map_editor_states', [
            'map_id' => $map->id,
            'user_id' => $admin->id,
            'history_index' => 0,
        ]);
    }

    public function test_room_created_in_expanded_canvas_area_receives_its_four_walls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create([
            'name' => 'Denah Canvas Diperluas',
            'digital_design_settings' => ['canvas' => ['width' => 2000, 'height' => 1000]],
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('admin.maps.digital.rooms.store', $map),
            [
                'name' => 'Ruang Ekstensi',
                'code' => 'EXT-01',
                'floor' => 'Lantai 1',
                'function' => 'Ruang uji canvas',
                'requires_door' => false,
                'x' => 1500,
                'y' => 800,
                'width' => 120,
                'height' => 90,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('auto_setup.created_walls', 4)
            ->assertJsonPath('auto_setup.created_door', false);

        $room = Room::query()->where('map_id', $map->id)->where('code', 'EXT-01')->firstOrFail();
        $this->assertEquals([125.0, round(800 / 7, 4)], [(float) $room->x, (float) $room->y]);
        $this->assertSame(4, Wall::query()->where('map_id', $map->id)->where('room_id', $room->id)->count());
        $this->assertDatabaseHas('map_elements', [
            'map_id' => $map->id,
            'room_id' => $room->id,
            'type' => 'room',
            'x' => 1500,
            'y' => 800,
        ]);
    }

}
