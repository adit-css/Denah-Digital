<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Builds the four stable, Room-owned perimeter segments from Room geometry.
 * Shared edges are intentionally kept once for each owning Room so each Room
 * can move independently without leaving its own perimeter behind.
 */
class RoomPerimeterWallBuilder
{
    /** @return array<int, array<string, mixed>> */
    public function build(
        Collection|array $rooms,
        array $reviewByRoom = [],
        float $maxX = 100.001,
        float $maxY = 100.001
    ): array
    {
        $walls = [];
        $sides = [
            'top' => static fn (float $x, float $y, float $w, float $h): array => [$x, $y, $x + $w, $y],
            'right' => static fn (float $x, float $y, float $w, float $h): array => [$x + $w, $y, $x + $w, $y + $h],
            'bottom' => static fn (float $x, float $y, float $w, float $h): array => [$x, $y + $h, $x + $w, $y + $h],
            'left' => static fn (float $x, float $y, float $w, float $h): array => [$x, $y, $x, $y + $h],
        ];

        foreach ($rooms as $room) {
            // Room records are Eloquent models in the application, while the
            // builder is also used by analysis/tests with plain geometry arrays.
            $value = static fn (string $key, mixed $default = null): mixed => is_array($room)
                ? ($room[$key] ?? $default)
                : ($room->{$key} ?? $default);

            $roomId = (int) $value('id', 0);
            $x = (float) $value('x', 0);
            $y = (float) $value('y', 0);
            $width = (float) $value('width', 0);
            $height = (float) $value('height', 0);

            if ($roomId < 1 || $width <= 0 || $height <= 0
                || $x < 0 || $y < 0 || $x + $width > $maxX + 0.001 || $y + $height > $maxY + 0.001) {
                continue;
            }

            foreach ($sides as $side => $coordinates) {
                [$x1, $y1, $x2, $y2] = $coordinates($x, $y, $width, $height);
                $review = $reviewByRoom[$roomId][$side] ?? [];
                $status = is_array($review) ? ($review['status'] ?? 'baseline') : 'baseline';
                $reviewConfidence = is_array($review) && is_numeric($review['confidence'] ?? null)
                    ? max(0.0, min(1.0, (float) $review['confidence']))
                    : null;
                $reason = is_array($review) && is_string($review['reason'] ?? null)
                    ? trim($review['reason'])
                    : '';

                $walls[] = [
                    'room_id' => $roomId,
                    'x1' => round($x1, 4),
                    'y1' => round($y1, 4),
                    'x2' => round($x2, 4),
                    'y2' => round($y2, 4),
                    'type' => 'room',
                    'side' => $side,
                    'confidence' => $reviewConfidence ?? 0.72,
                    'reason' => $reason !== ''
                        ? 'Perimeter Room #' . $roomId . ' (' . $status . '): ' . $reason
                        : 'Perimeter otomatis dari geometri Room #' . $roomId . '; Wall terikat otomatis ke Room pemiliknya.',
                    'source' => 'room_perimeter',
                    'validation' => 'room_owned',
                    'owner_name' => (string) $value('name', 'Room #' . $roomId),
                    'floor' => (string) ($value('floor') ?: 'Lantai 1'),
                ];
            }
        }

        return $walls;
    }

    /**
     * Deduplicate AI proposals without ever merging Room-owned perimeter rows.
     * In particular, coincident edges from adjacent Rooms remain separate rows.
     *
     * @param array<int, array<string, mixed>> $walls
     * @return array<int, array<string, mixed>>
     */
    public function deduplicate(array $walls): array
    {
        $result = [];
        $extraSegments = [];

        foreach ($walls as $wall) {
            if (($wall['source'] ?? null) !== 'ai_extra') {
                $result[] = $wall;
                continue;
            }

            $roomId = isset($wall['room_id']) ? (int) $wall['room_id'] : null;
            $duplicate = false;
            foreach ($extraSegments as $existing) {
                if (($existing['room_id'] ?? null) !== $roomId
                    || ($existing['type'] ?? null) !== ($wall['type'] ?? null)) {
                    continue;
                }

                if ($this->segmentDifference($existing, $wall) <= 0.35) {
                    $duplicate = true;
                    break;
                }
            }

            if (!$duplicate) {
                $extraSegments[] = $wall;
                $result[] = $wall;
            }
        }

        return $result;
    }

    private function segmentDifference(array $a, array $b): float
    {
        $direct = hypot((float) $a['x1'] - (float) $b['x1'], (float) $a['y1'] - (float) $b['y1'])
            + hypot((float) $a['x2'] - (float) $b['x2'], (float) $a['y2'] - (float) $b['y2']);
        $reverse = hypot((float) $a['x1'] - (float) $b['x2'], (float) $a['y1'] - (float) $b['y2'])
            + hypot((float) $a['x2'] - (float) $b['x1'], (float) $a['y2'] - (float) $b['y1']);

        return min($direct, $reverse);
    }
}
