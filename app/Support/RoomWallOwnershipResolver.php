<?php

namespace App\Support;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Room;
use App\Models\Wall;
use Illuminate\Support\Collection;

/** Conservative geometry-based ownership resolver for AI and legacy Wall lines. */
class RoomWallOwnershipResolver
{
    /**
     * Resolve an AI extra Wall to one unique Room only when most of the segment
     * lies inside that Room. Corridor/building walls spanning multiple Rooms stay
     * unowned rather than being attached to an arbitrary nearest Room.
     */
    public function resolveExtraOwner(array $segment, Collection $rooms, ?int $preferredRoomId = null): ?Room
    {
        $scores = [];
        foreach ($rooms as $room) {
            if ($preferredRoomId !== null && (int) $room->id !== $preferredRoomId) {
                continue;
            }
            $ratio = $this->insideRatio($segment, $room, 0.2);
            if ($ratio >= 0.8) {
                $scores[] = ['room' => $room, 'ratio' => $ratio];
            }
        }

        usort($scores, static fn (array $a, array $b): int => $b['ratio'] <=> $a['ratio']);
        if ($scores === []) {
            return null;
        }

        if ($preferredRoomId !== null) {
            return $scores[0]['room'];
        }

        $best = $scores[0];
        $second = $scores[1] ?? null;
        if ($second !== null && ($best['ratio'] - $second['ratio']) < 0.2) {
            return null;
        }

        return $best['room'];
    }

    /** Confirm a claimed Room/side pair against the actual Room geometry. */
    public function matchesRoomSide(array $segment, Room $room, string $side, float $tolerance = 0.8): bool
    {
        $bounds = $this->roomBounds($room);
        if ($bounds === null || !in_array($side, ['top', 'right', 'bottom', 'left'], true)) {
            return false;
        }

        return $this->segmentDifference($segment, $this->roomEdge($bounds, $side)) <= $tolerance;
    }

    /** Find a unique Room side that matches a perimeter segment. */
    public function resolvePerimeterOwner(array $segment, Collection $rooms, ?string $side = null): ?Room
    {
        $matches = [];
        foreach ($rooms as $room) {
            $bounds = $this->roomBounds($room);
            if ($bounds === null) {
                continue;
            }
            foreach (['top', 'right', 'bottom', 'left'] as $candidateSide) {
                if ($side !== null && $side !== $candidateSide) {
                    continue;
                }
                $edge = $this->roomEdge($bounds, $candidateSide);
                if ($this->segmentDifference($segment, $edge) <= 0.8) {
                    $matches[] = ['room' => $room, 'side' => $candidateSide];
                }
            }
        }

        // Shared physical edges intentionally match two Room owners. This
        // resolver refuses to guess; normal AI perimeter output carries room_id.
        return count($matches) === 1 ? $matches[0]['room'] : null;
    }

    /**
     * Resolve the owner of a saved MapElement Wall.
     *
     * AI-managed perimeter records carry an explicit room:<id>:<side> sync key,
     * which is authoritative even when the segment is shared by adjacent Rooms.
     * Legacy editor walls without metadata still require a unique geometric match.
     */
    public function resolveMapElementOwner(MapElement $element, Map $map, Collection $rooms): ?Room
    {
        $metadata = is_array($element->metadata) ? $element->metadata : [];
        $syncKey = data_get($metadata, 'ai_wall_sync_key');

        if (is_string($syncKey)
            && preg_match('/^room:(\d+):(top|right|bottom|left)$/', $syncKey, $matches) === 1) {
            $ownerId = (int) $matches[1];
            $owner = $rooms->first(fn (Room $room) => (int) $room->id === $ownerId);
            if ($owner) {
                return $owner;
            }
        }

        $aiWallId = data_get($metadata, 'ai_wall_id');
        if (is_numeric($aiWallId)) {
            $aiWall = Wall::query()
                ->where('map_id', $map->id)
                ->whereKey((int) $aiWallId)
                ->first();
            if ($aiWall && $aiWall->room_id !== null) {
                $owner = $rooms->first(fn (Room $room) => (int) $room->id === (int) $aiWall->room_id);
                if ($owner) {
                    return $owner;
                }
            }
        }

        if ($element->room_id !== null) {
            $currentOwner = $rooms->first(fn (Room $room) => (int) $room->id === (int) $element->room_id);
            if ($currentOwner) {
                return $currentOwner;
            }
        }

        if (is_array($element->points) && count($element->points) === 2) {
            return $this->resolveCanvasPointsOwner($element->points, $rooms);
        }

        return null;
    }

    /** Resolve an old MapElement Wall whose points are stored on a 1200x700 canvas. */
    public function resolveCanvasPointsOwner(array $points, Collection $rooms): ?Room
    {
        if (count($points) < 2 || !isset($points[0][0], $points[0][1], $points[1][0], $points[1][1])) {
            return null;
        }

        $segment = [
            'x1' => (float) $points[0][0] / 12.0,
            'y1' => (float) $points[0][1] / 7.0,
            'x2' => (float) $points[1][0] / 12.0,
            'y2' => (float) $points[1][1] / 7.0,
        ];

        return $this->resolveExtraOwner($segment, $rooms);
    }

    public function insideRatio(array $segment, Room $room, float $margin = 0.2): float
    {
        $bounds = $this->roomBounds($room);
        if ($bounds === null) {
            return 0.0;
        }

        $inside = 0;
        $samples = [0.05, 0.2, 0.35, 0.5, 0.65, 0.8, 0.95];
        foreach ($samples as $t) {
            $x = (float) $segment['x1'] + (((float) $segment['x2'] - (float) $segment['x1']) * $t);
            $y = (float) $segment['y1'] + (((float) $segment['y2'] - (float) $segment['y1']) * $t);
            if ($x >= $bounds['x'] - $margin && $x <= $bounds['x'] + $bounds['width'] + $margin
                && $y >= $bounds['y'] - $margin && $y <= $bounds['y'] + $bounds['height'] + $margin) {
                $inside++;
            }
        }

        return $inside / count($samples);
    }

    public function segmentDifference(array $a, array $b): float
    {
        $direct = hypot((float) $a['x1'] - (float) $b['x1'], (float) $a['y1'] - (float) $b['y1'])
            + hypot((float) $a['x2'] - (float) $b['x2'], (float) $a['y2'] - (float) $b['y2']);
        $reverse = hypot((float) $a['x1'] - (float) $b['x2'], (float) $a['y1'] - (float) $b['y2'])
            + hypot((float) $a['x2'] - (float) $b['x1'], (float) $a['y2'] - (float) $b['y1']);

        return min($direct, $reverse);
    }

    private function roomBounds(Room $room): ?array
    {
        $x = $room->x;
        $y = $room->y;
        $width = $room->width;
        $height = $room->height;
        if (!is_numeric($x) || !is_numeric($y) || !is_numeric($width) || !is_numeric($height)
            || (float) $width <= 0 || (float) $height <= 0) {
            return null;
        }

        return ['x' => (float) $x, 'y' => (float) $y, 'width' => (float) $width, 'height' => (float) $height];
    }

    private function roomEdge(array $bounds, string $side): array
    {
        $x = $bounds['x'];
        $y = $bounds['y'];
        $w = $bounds['width'];
        $h = $bounds['height'];

        return match ($side) {
            'top' => ['x1' => $x, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y],
            'right' => ['x1' => $x + $w, 'y1' => $y, 'x2' => $x + $w, 'y2' => $y + $h],
            'bottom' => ['x1' => $x, 'y1' => $y + $h, 'x2' => $x + $w, 'y2' => $y + $h],
            default => ['x1' => $x, 'y1' => $y, 'x2' => $x, 'y2' => $y + $h],
        };
    }
}
