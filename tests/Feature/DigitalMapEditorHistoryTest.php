<?php

namespace Tests\Feature;

use App\Models\Map;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalMapEditorHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_history_is_saved_per_map_and_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Digital']);
        $entries = [[
            'kind' => 'room-geometry',
            'elementId' => '17',
            'before' => ['x' => 100, 'y' => 100, 'width' => 200, 'height' => 100],
            'after' => ['x' => 150, 'y' => 120, 'width' => 200, 'height' => 100],
        ]];

        $this->actingAs($admin)
            ->putJson(route('admin.maps.digital.history.update', $map), [
                'entries' => $entries,
                'index' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('index', 0)
            ->assertJsonPath('count', 1);

        $this->assertDatabaseHas('digital_map_editor_states', [
            'map_id' => $map->id,
            'user_id' => $admin->id,
            'history_index' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.maps.digital.index', $map))
            ->assertOk()
            ->assertViewHas('digitalHistoryState', function (array $state) use ($entries): bool {
                return $state['index'] === 0 && $state['entries'] === $entries;
            });
    }
    public function test_legacy_room_geometry_and_undo_history_are_committed_together(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Legacy History']);
        $room = Room::create([
            'map_id' => $map->id,
            'name' => 'Ruang Legacy',
            'floor' => 'Lantai 1',
            'x' => 10,
            'y' => 10,
            'width' => 20,
            'height' => 15,
        ]);
        $history = [
            'entries' => [[
                'kind' => 'legacy-room-geometry',
                'roomId' => $room->id,
                'before' => ['x' => 120, 'y' => 70, 'width' => 240, 'height' => 105],
                'after' => ['x' => 180, 'y' => 140, 'width' => 240, 'height' => 105],
            ]],
            'index' => 0,
        ];

        $this->actingAs($admin)->putJson(route('admin.maps.rooms.update', [$map, $room]), [
            'name' => $room->name,
            'code' => $room->code,
            'floor' => 'Lantai 1',
            'function' => $room->function,
            'capacity' => $room->capacity,
            'description' => $room->description,
            'facilities_text' => '',
            'x' => 15,
            'y' => 20,
            'width' => 20,
            'height' => 15,
            'editor_history' => $history,
        ])->assertOk()
            ->assertJsonPath('editor_history_saved', true);

        $room->refresh();
        $this->assertEquals([15.0, 20.0], [(float) $room->x, (float) $room->y]);
        $this->assertDatabaseHas('digital_map_editor_states', [
            'map_id' => $map->id,
            'user_id' => $admin->id,
            'history_index' => 0,
        ]);
    }

    public function test_builtin_design_transform_and_undo_history_are_committed_together(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $map = Map::create(['name' => 'Denah Builtin Design History']);
        $history = [
            'entries' => [[
                'kind' => 'builtin-design-transform',
                'designKey' => 'basketball',
                'before' => ['scale' => 1, 'offset_x' => 0, 'offset_y' => 0, 'rotation' => 0, 'opacity' => 1, 'fit' => 'stretch'],
                'after' => ['scale' => 1.25, 'offset_x' => 4, 'offset_y' => -3, 'rotation' => 90, 'opacity' => .8, 'fit' => 'contain'],
            ]],
            'index' => 0,
        ];

        $this->actingAs($admin)
            ->putJson(route('admin.maps.digital.designs.apply', $map), [
                'builtin_design_key' => 'basketball',
                'design_transform' => $history['entries'][0]['after'],
                'editor_history' => $history,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('design_key', 'basketball')
            ->assertJsonPath('editor_history_saved', true)
            ->assertJsonPath('editor_history.index', 0);

        $map->refresh();
        $this->assertEquals(1.25, (float) data_get($map->digital_design_settings, 'basketball.scale'));
        $this->assertEquals(90.0, (float) data_get($map->digital_design_settings, 'basketball.rotation'));
        $this->assertDatabaseHas('digital_map_editor_states', [
            'map_id' => $map->id,
            'user_id' => $admin->id,
            'history_index' => 0,
        ]);
    }


}
