<?php

namespace Tests\Feature;

use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\User;
use App\Models\Wall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomDigitalSetupServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_room_in_digital_map_creates_four_walls_and_one_door_by_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);

        $response = $this->actingAs($admin)->postJson(
            route('admin.maps.digital.rooms.store', $map),
            [
                'name' => 'Laboratorium Komputer',
                'code' => 'LAB-KOM',
                'floor' => 'Lantai 1',
                'function' => 'Pembelajaran komputer',
                'capacity' => 32,
                'description' => 'Ruang uji pembuatan Room dari editor digital.',
                'facilities_text' => "Komputer\nMeja\nKursi",
                'requires_door' => true,
                'x' => 120,
                'y' => 140,
                'width' => 240,
                'height' => 140,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('auto_setup.created_walls', 4)
            ->assertJsonPath('auto_setup.created_door', true);

        $roomId = (int) $response->json('room.id');
        $this->assertDatabaseCount('walls', 4);
        $this->assertDatabaseCount('doors', 1);
        $this->assertDatabaseHas('rooms', [
            'id' => $roomId,
            'map_id' => $map->id,
            'name' => 'Laboratorium Komputer',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 20,
        ]);
        $this->assertDatabaseCount('map_elements', 5); // 1 Room + 4 Wall mirror.
    }

    public function test_room_setup_is_idempotent_and_does_not_make_a_door_for_an_outdoor_room(): void
    {
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Lapangan Upacara',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 30,
            'height' => 25,
            'requires_door' => false,
        ]);

        $service = app(\App\Support\RoomDigitalSetupService::class);
        $first = $service->ensure($room);
        $second = $service->ensure($room->fresh());

        $this->assertSame(4, $first['created_walls']);
        $this->assertSame(0, $second['created_walls']);
        $this->assertSame(false, $second['created_door']);
        $this->assertSame(4, Wall::query()->where('room_id', $room->id)->count());
        $this->assertSame(0, Door::query()->where('room_id', $room->id)->count());
        $this->assertSame(4, MapElement::query()->where('room_id', $room->id)->where('type', 'wall')->count());
    }

    public function test_linking_an_existing_room_to_digital_map_also_creates_its_walls_and_door(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Guru',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 10,
            'width' => 20,
            'height' => 15,
            'requires_door' => true,
        ]);

        $this->actingAs($admin)->postJson(
            route('admin.maps.digital.elements.store', $map),
            [
                'type' => 'room',
                'room_id' => $room->id,
                'floor' => 'Lantai 1',
                'x' => 180,
                'y' => 140,
                'width' => 240,
                'height' => 105,
            ]
        )->assertOk()->assertJsonPath('auto_setup.created_walls', 4)
          ->assertJsonPath('auto_setup.created_door', true);

        $this->assertDatabaseCount('walls', 4);
        $this->assertDatabaseCount('doors', 1);
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'x' => 15,
            'y' => 20,
            'width' => 20,
            'height' => 15,
        ]);
    }

    public function test_room_information_can_be_updated_and_room_can_be_deleted_from_digital_map(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);

        $created = $this->actingAs($admin)->postJson(
            route('admin.maps.digital.rooms.store', $map),
            [
                'name' => 'Ruang Multimedia',
                'floor' => 'Lantai 2',
                'requires_door' => true,
                'x' => 240,
                'y' => 210,
                'width' => 180,
                'height' => 120,
            ]
        )->assertCreated();

        $roomId = (int) $created->json('room.id');
        $room = Room::query()->findOrFail($roomId);

        $this->putJson(route('admin.maps.digital.rooms.update', [$map, $room]), [
            'name' => 'Ruang Multimedia Baru',
            'code' => 'R-MULTI',
            'floor' => 'Lantai 2',
            'function' => 'Produksi media',
            'capacity' => 25,
            'description' => 'Informasi ruang sudah diperbarui.',
            'facilities_text' => "Kamera
Komputer",
            'requires_door' => false,
        ])->assertOk()->assertJsonPath('room.name', 'Ruang Multimedia Baru');

        $this->assertDatabaseHas('rooms', [
            'id' => $roomId,
            'name' => 'Ruang Multimedia Baru',
            'code' => 'R-MULTI',
            'capacity' => 25,
        ]);
        $this->assertDatabaseMissing('doors', ['room_id' => $roomId]);

        $this->deleteJson(route('admin.maps.digital.rooms.destroy', [$map, $room]))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseMissing('rooms', ['id' => $roomId]);
        $this->assertDatabaseMissing('walls', ['room_id' => $roomId]);
        $this->assertDatabaseMissing('doors', ['room_id' => $roomId]);
        $this->assertDatabaseMissing('map_elements', ['room_id' => $roomId]);
    }

    public function test_turning_off_door_requirement_removes_only_the_automatic_starter_door(): void
    {
        $map = Map::create(['name' => 'Denah Digital']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Uji',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 20,
            'width' => 20,
            'height' => 15,
            'requires_door' => true,
        ]);

        $service = app(\App\Support\RoomDigitalSetupService::class);
        $service->ensure($room);
        $this->assertSame(1, Door::query()->where('room_id', $room->id)->count());

        $room->requires_door = false;
        $room->save();
        $service->ensure($room->fresh());

        $this->assertSame(0, Door::query()->where('room_id', $room->id)->count());
    }
    public function test_multiple_rooms_can_be_updated_from_the_digital_map_manager(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $first = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang Lama A', 'floor' => 'Lantai 1',
            'x' => 10, 'y' => 10, 'width' => 20, 'height' => 15,
            'requires_door' => true,
        ]);
        $second = Room::create([
            'map_id' => $map->id, 'name' => 'Ruang Lama B', 'floor' => 'Lantai 1',
            'x' => 40, 'y' => 10, 'width' => 20, 'height' => 15,
            'requires_door' => true,
        ]);

        $this->actingAs($admin)->putJson(route('admin.maps.digital.rooms.bulk-update', $map), [
            'rooms' => [
                [
                    'id' => $first->id, 'name' => 'Laboratorium IPA', 'code' => 'LAB-IPA',
                    'floor' => 'Lantai 1', 'function' => 'Praktikum', 'capacity' => 30,
                    'description' => 'Laboratorium ilmu pengetahuan alam.',
                    'facilities_text' => "Meja Praktikum\nMikroskop", 'requires_door' => true,
                ],
                [
                    'id' => $second->id, 'name' => 'Ruang Multimedia', 'code' => 'R-MULTI',
                    'floor' => 'Lantai 2', 'function' => 'Produksi media', 'capacity' => 24,
                    'description' => 'Ruang multimedia sekolah.',
                    'facilities_text' => "Komputer\nProyektor", 'requires_door' => true,
                ],
            ],
        ])->assertOk()
          ->assertJsonPath('success', true)
          ->assertJsonPath('rooms.0.name', 'Laboratorium IPA')
          ->assertJsonPath('rooms.1.floor', 'Lantai 2');

        $this->assertDatabaseHas('rooms', [
            'id' => $first->id,
            'name' => 'Laboratorium IPA',
            'code' => 'LAB-IPA',
            'capacity' => 30,
        ]);
        $this->assertDatabaseHas('rooms', [
            'id' => $second->id,
            'name' => 'Ruang Multimedia',
            'floor' => 'Lantai 2',
        ]);
    }

}
