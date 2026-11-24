<?php

namespace Tests\Feature;

use App\Models\Map;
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
}
