<?php

namespace App\Support;

use App\Models\Door;
use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Room;
use App\Models\Wall;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Deletes a Room and every map artifact that belongs to it in one transaction. */
class RoomArtifactCleanupService
{
    public function delete(Map $map, Room $room): array
    {
        if ((int) $room->map_id !== (int) $map->id) {
            throw (new ModelNotFoundException())->setModel(Room::class, [$room->id]);
        }

        $photoPath = $room->photo_path;
        $roomName = (string) $room->name;

        $counts = DB::transaction(function () use ($map, $room): array {
            $roomElements = MapElement::query()
                ->where('map_id', $map->id)
                ->where('room_id', $room->id)
                ->get(['id', 'metadata']);

            // AI Wall mirrors carry the canonical Wall ID in metadata. Include
            // that source even when an older row lost its room_id relationship.
            $managedWallIds = $roomElements
                ->filter(function (MapElement $element): bool {
                    $managed = data_get($element->metadata, 'ai_wall_managed');
                    $wallId = (int) data_get($element->metadata, 'ai_wall_id', 0);
                    return ($managed === true || $managed === 1 || $managed === '1') && $wallId > 0;
                })
                ->map(fn (MapElement $element): int => (int) data_get($element->metadata, 'ai_wall_id'));

            $wallIds = Wall::query()
                ->where('map_id', $map->id)
                ->where('room_id', $room->id)
                ->pluck('id')
                ->merge($managedWallIds)
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values();

            $openingQuery = Opening::query()
                ->where('map_id', $map->id)
                ->where(function ($query) use ($room, $wallIds): void {
                    $query->where('room_id', $room->id);
                    if ($wallIds->isNotEmpty()) {
                        $query->orWhereIn('wall_id', $wallIds);
                    }
                });
            $openings = $openingQuery->delete();

            $doors = Door::query()
                ->where('map_id', $map->id)
                ->where('room_id', $room->id)
                ->delete();

            $elements = MapElement::query()
                ->where('map_id', $map->id)
                ->where('room_id', $room->id)
                ->delete();

            $walls = $wallIds->isEmpty()
                ? 0
                : Wall::query()
                    ->where('map_id', $map->id)
                    ->whereIn('id', $wallIds)
                    ->delete();

            $room->delete();

            // Histories may refer to geometry IDs which no longer exist. Clear
            // them for this map so Undo cannot replay stale object references.
            if (DB::getSchemaBuilder()->hasTable('digital_map_editor_states')) {
                DB::table('digital_map_editor_states')
                    ->where('map_id', $map->id)
                    ->update([
                        'history_entries' => json_encode([]),
                        'history_index' => -1,
                        'updated_at' => now(),
                    ]);
            }

            return [
                'rooms' => 1,
                'walls' => (int) $walls,
                'doors' => (int) $doors,
                'openings' => (int) $openings,
                'map_elements' => (int) $elements,
            ];
        }, 3);

        return [
            'name' => $roomName,
            'photo_path' => $photoPath,
            'deleted' => $counts,
            'total' => array_sum($counts),
        ];
    }
}
