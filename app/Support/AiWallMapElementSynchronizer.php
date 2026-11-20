<?php

namespace App\Support;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\Wall;
use Illuminate\Support\Collection;

/**
 * Mirrors Room-owned AI Walls into the Digital Map element layer. This is the
 * bridge that makes the visitor/admin map use the same bound Room geometry.
 */
class AiWallMapElementSynchronizer
{
    public function __construct(private readonly RoomWallOwnershipResolver $ownershipResolver)
    {
    }

    /**
     * Rebuild only AI-managed MapElement mirrors from the canonical Wall table.
     * Manual editor walls are never adopted, modified, or deleted here.
     *
     * Wall coordinates use a 0-100 system, while Digital Map uses a 1200x700
     * SVG canvas. This method is intentionally safe to run repeatedly.
     *
     * @return array{created:int,updated:int,removed_stale:int,removed_duplicates:int,synchronized:int}
     */
    public function synchronizeMapMirrors(Map $map): array
    {
        $rooms = $map->rooms()->orderBy('id')->get()->keyBy('id');
        $walls = $map->walls()->orderBy('id')->get();
        $elements = $map->mapElements()->where('type', 'wall')->orderBy('id')->get();
        $managedElements = $elements->filter(fn (MapElement $element): bool => $this->isManagedMirror($element))->values();

        $wallIds = $walls->keyBy(fn (Wall $wall) => (int) $wall->id);
        $claimedElementIds = [];
        $created = 0;
        $updated = 0;
        $removedStale = 0;
        $removedDuplicates = 0;
        $synchronized = 0;

        foreach ($walls as $wall) {
            $wallId = (int) $wall->id;
            $room = $wall->room_id !== null ? $rooms->get((int) $wall->room_id) : null;
            $side = (string) ($wall->side ?? 'custom');
            $isPerimeter = $room !== null
                && $wall->type === 'room'
                && in_array($side, ['top', 'right', 'bottom', 'left'], true);
            $syncKey = $isPerimeter
                ? 'room:' . (int) $room->id . ':' . $side
                : 'ai-wall:' . $wallId;

            $points = [
                [round((float) $wall->x1 * 12.0, 4), round((float) $wall->y1 * 7.0, 4)],
                [round((float) $wall->x2 * 12.0, 4), round((float) $wall->y2 * 7.0, 4)],
            ];
            $metadata = [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => $syncKey,
                'ai_wall_id' => $wallId,
                'ai_wall_batch_id' => $wall->ai_batch_id,
                'ai_wall_side' => $side,
                'ai_wall_source' => $isPerimeter ? 'room_perimeter' : 'ai_extra',
            ];

            // Sync key is authoritative for Room perimeter walls. AI Wall ID is
            // the fallback for older rows or extra walls whose key has changed.
            $candidates = $managedElements->filter(function (MapElement $candidate) use ($syncKey, $wallId, $claimedElementIds): bool {
                if (isset($claimedElementIds[(int) $candidate->id])) {
                    return false;
                }

                return data_get($candidate->metadata, 'ai_wall_sync_key') === $syncKey
                    || (int) data_get($candidate->metadata, 'ai_wall_id', 0) === $wallId;
            })->values();

            $element = $candidates->first();

            // Unowned AI walls remain in the Wall table and are rendered in the
            // Rooms editor. Do not create a Digital Map mirror without a Room,
            // but still refresh an existing AI-managed mirror when one exists.
            if (!$element && !$room) {
                continue;
            }

            if ($element) {
                $existingMetadata = is_array($element->metadata) ? $element->metadata : [];
                $changes = [
                    'room_id' => $wall->room_id,
                    'floor' => $room?->floor ?: ($element->floor ?: 'Lantai 1'),
                    'points' => $points,
                    'metadata' => array_merge($existingMetadata, $metadata),
                    'stroke' => $element->stroke ?: '#374151',
                    'stroke_width' => $element->stroke_width ?: 3.5,
                    'fill' => $element->fill ?: 'none',
                    'z_index' => $element->z_index ?: 5,
                ];

                $element->forceFill($changes);
                if ($element->isDirty()) {
                    $element->save();
                    $updated++;
                }
                $claimedElementIds[(int) $element->id] = true;
            } else {
                $element = $map->mapElements()->create([
                    'type' => 'wall',
                    'room_id' => $wall->room_id,
                    'floor' => $room->floor ?: 'Lantai 1',
                    'points' => $points,
                    'stroke' => '#374151',
                    'stroke_width' => 3.5,
                    'fill' => 'none',
                    'z_index' => 5,
                    'metadata' => $metadata,
                ]);
                $claimedElementIds[(int) $element->id] = true;
                $created++;
            }

            $synchronized++;

            // Duplicate AI mirrors for the same Wall/side are safe to remove;
            // this does not touch unmarked/manual MapElement wall records.
            foreach ($candidates as $duplicate) {
                if ((int) $duplicate->id === (int) $element->id) {
                    continue;
                }
                $duplicate->delete();
                $claimedElementIds[(int) $duplicate->id] = true;
                $removedDuplicates++;
            }
        }

        // Remove only derived AI mirrors whose source Wall no longer exists.
        // Legacy room_box polygons and manually drawn walls are intentionally
        // left alone and continue to be handled by the rendering filter.
        foreach ($managedElements as $element) {
            if (isset($claimedElementIds[(int) $element->id])) {
                continue;
            }

            $syncKey = (string) data_get($element->metadata, 'ai_wall_sync_key', '');
            $aiWallId = (int) data_get($element->metadata, 'ai_wall_id', 0);
            $isRoomSideMirror = preg_match('/^room:(\d+):(top|right|bottom|left)$/', $syncKey) === 1;
            $isExtraMirror = preg_match('/^ai-wall:(\d+)$/', $syncKey) === 1;
            $hasMissingWallSource = $aiWallId > 0 && !$wallIds->has($aiWallId);

            if ($isRoomSideMirror || $isExtraMirror || $hasMissingWallSource) {
                $element->delete();
                $removedStale++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'removed_stale' => $removedStale,
            'removed_duplicates' => $removedDuplicates,
            'synchronized' => $synchronized,
        ];
    }

    private function isManagedMirror(MapElement $element): bool
    {
        $managed = data_get($element->metadata, 'ai_wall_managed');

        return $element->type === 'wall' && ($managed === true || $managed === 1 || $managed === '1');
    }

    /**
     * @param Collection<int, Wall> $aiWalls
     * @return array{created:int,updated:int,bound_existing:int,auto_bound_legacy:int,unowned:int,removed_stale:int}
     */
    public function synchronize(Map $map, Collection $aiWalls): array
    {
        $rooms = $map->rooms()->orderBy('id')->get()->keyBy('id');
        $elements = $map->mapElements()->where('type', 'wall')->orderBy('id')->get();

        // Bersihkan duplikat yang dibuat oleh Apply AI Wall lama: hanya record
        // AI-managed dengan sync key yang persis sama yang boleh digabung.
        // Wall manual dan dinding bersama dengan key berbeda tidak disentuh.
        $firstManagedByKey = [];
        foreach ($elements as $element) {
            if (data_get($element->metadata, 'ai_wall_managed') !== true) {
                continue;
            }
            $syncKey = data_get($element->metadata, 'ai_wall_sync_key');
            if (!is_string($syncKey) || $syncKey === '') {
                continue;
            }
            if (!isset($firstManagedByKey[$syncKey])) {
                $firstManagedByKey[$syncKey] = (int) $element->id;
                continue;
            }
            $element->delete();
        }
        $elements = $map->mapElements()->where('type', 'wall')->orderBy('id')->get();

        $claimedElementIds = [];
        $created = 0;
        $updated = 0;
        $boundExisting = 0;
        $autoBoundLegacy = 0;
        $unowned = 0;

        // First bind existing unowned editor walls that sit clearly inside one
        // Room. Walls in shared corridors or overlapping Room areas stay general.
        foreach ($elements as $element) {
            if ($element->room_id !== null || !is_array($element->points) || count($element->points) !== 2) {
                continue;
            }

            $owner = $this->ownershipResolver->resolveCanvasPointsOwner($element->points, $rooms);
            if (!$owner) {
                continue;
            }

            $element->forceFill([
                'room_id' => $owner->id,
                'floor' => $owner->floor ?: 'Lantai 1',
            ])->save();
            $autoBoundLegacy++;
        }

        $activeManagedKeys = [];

        foreach ($aiWalls as $wall) {
            $roomId = $wall->room_id !== null ? (int) $wall->room_id : null;
            $room = $roomId !== null ? $rooms->get($roomId) : null;
            if (!$room) {
                $unowned++;
                continue;
            }

            $side = (string) ($wall->side ?? 'custom');
            $isPerimeter = $wall->type === 'room' && in_array($side, ['top', 'right', 'bottom', 'left'], true);
            $syncKey = $isPerimeter
                ? "room:{$roomId}:{$side}"
                : "ai-wall:" . (int) $wall->id;
            $activeManagedKeys[$syncKey] = true;

            $points = [
                [round((float) $wall->x1 * 12.0, 4), round((float) $wall->y1 * 7.0, 4)],
                [round((float) $wall->x2 * 12.0, 4), round((float) $wall->y2 * 7.0, 4)],
            ];

            $metadata = [
                'ai_wall_managed' => true,
                'ai_wall_sync_key' => $syncKey,
                'ai_wall_id' => (int) $wall->id,
                'ai_wall_batch_id' => $wall->ai_batch_id,
                'ai_wall_side' => $side,
                'ai_wall_source' => $isPerimeter ? 'room_perimeter' : 'ai_extra',
            ];

            $element = $elements->first(function (MapElement $candidate) use ($syncKey, $claimedElementIds): bool {
                return !isset($claimedElementIds[(int) $candidate->id])
                    && data_get($candidate->metadata, 'ai_wall_managed') === true
                    && data_get($candidate->metadata, 'ai_wall_sync_key') === $syncKey;
            });

            if (!$element) {
                $element = $this->findMatchingLegacyElement(
                    $elements,
                    $claimedElementIds,
                    $points,
                    $roomId,
                );
            }

            if ($element) {
                $oldRoomId = $element->room_id;
                $existingMetadata = is_array($element->metadata) ? $element->metadata : [];
                $element->forceFill([
                    'room_id' => $roomId,
                    'floor' => $room->floor ?: 'Lantai 1',
                    'points' => $points,
                    'metadata' => array_merge($existingMetadata, $metadata),
                    'stroke' => $element->stroke ?: '#374151',
                    'stroke_width' => $element->stroke_width ?: 3.5,
                    'fill' => $element->fill ?: 'none',
                    'z_index' => $element->z_index ?: 5,
                ])->save();
                $claimedElementIds[(int) $element->id] = true;
                $updated++;
                if ($oldRoomId === null) {
                    $boundExisting++;
                }
            } else {
                $element = $map->mapElements()->create([
                    'type' => 'wall',
                    'room_id' => $roomId,
                    'floor' => $room->floor ?: 'Lantai 1',
                    'points' => $points,
                    'stroke' => '#374151',
                    'stroke_width' => 3.5,
                    'fill' => 'none',
                    'z_index' => 5,
                    'metadata' => $metadata,
                ]);
                $elements->push($element);
                $claimedElementIds[(int) $element->id] = true;
                $created++;
            }
        }

        // Remove only old AI-managed extra lines that are no longer included in
        // the selected/applied AI Wall set. Never delete manually drawn walls.
        $removedStale = 0;
        foreach ($elements as $element) {
            if (isset($claimedElementIds[(int) $element->id])
                || data_get($element->metadata, 'ai_wall_managed') !== true) {
                continue;
            }

            $key = data_get($element->metadata, 'ai_wall_sync_key');
            if (!is_string($key) || isset($activeManagedKeys[$key])) {
                continue;
            }

            // A stale extra was not selected in this Apply. A baseline key is
            // stale only when its owning Room no longer exists on this map.
            $removeStaleExtra = str_starts_with($key, 'ai-wall:');
            $removeDeletedRoomPerimeter = false;
            if (str_starts_with($key, 'room:')) {
                $parts = explode(':', $key);
                $ownerId = isset($parts[1]) ? (int) $parts[1] : 0;
                $removeDeletedRoomPerimeter = $ownerId > 0 && !$rooms->has($ownerId);
            }
            if ($removeStaleExtra || $removeDeletedRoomPerimeter) {
                $element->delete();
                $removedStale++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'bound_existing' => $boundExisting,
            'auto_bound_legacy' => $autoBoundLegacy,
            'unowned' => $unowned,
            'removed_stale' => $removedStale,
        ];
    }

    private function findMatchingLegacyElement(Collection $elements, array $claimedIds, array $aiPoints, int $roomId): ?MapElement
    {
        $best = null;
        $bestDifference = INF;

        foreach ($elements as $element) {
            if (isset($claimedIds[(int) $element->id])
                || !is_array($element->points)
                || count($element->points) !== 2) {
                continue;
            }
            if ($element->room_id !== null && (int) $element->room_id !== $roomId) {
                continue;
            }
            if (!isset($element->points[0][0], $element->points[0][1], $element->points[1][0], $element->points[1][1])) {
                continue;
            }

            $existingPoints = $element->points;
            $direct = hypot((float) $existingPoints[0][0] - (float) $aiPoints[0][0], (float) $existingPoints[0][1] - (float) $aiPoints[0][1])
                + hypot((float) $existingPoints[1][0] - (float) $aiPoints[1][0], (float) $existingPoints[1][1] - (float) $aiPoints[1][1]);
            $reverse = hypot((float) $existingPoints[0][0] - (float) $aiPoints[1][0], (float) $existingPoints[0][1] - (float) $aiPoints[1][1])
                + hypot((float) $existingPoints[1][0] - (float) $aiPoints[0][0], (float) $existingPoints[1][1] - (float) $aiPoints[0][1]);
            $difference = min($direct, $reverse);

            if ($difference < $bestDifference) {
                $bestDifference = $difference;
                $best = $element;
            }
        }

        // Canvas coordinates use 1200x700. 12 px is roughly 1% of map width;
        // more distant lines are not silently adopted as this Room's perimeter.
        return $best && $bestDifference <= 12.0 ? $best : null;
    }
}
