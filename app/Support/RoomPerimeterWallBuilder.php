<?php

namespace App\Support;


/**
 * Creates four room-owned perimeter walls for every valid Room rectangle.
 * Shared edges are intentionally kept twice when they belong to two Rooms.
 */
class RoomPerimeterWallBuilder
{
    /**
     * @param iterable $rooms Eloquent Room models or arrays with id/x/y/width/height.
     * @param array<int,array> $reviewsByRoom AI side reviews keyed by room id.
     * @return array<int,array<string,mixed>>
     */
    public function build(iterable $rooms, array $reviewsByRoom = []): array
    {
        $walls = [];

        foreach ($rooms as $room) {
            $get = static function (string $key) use ($room): mixed {
                if (is_array($room)) {
                    return $room[$key] ?? null;
                }
                return $room->{$key} ?? null;
            };

            $roomId = (int) $get('id');
            $x = (float) ($get('x') ?? 0);
            $y = (float) ($get('y') ?? 0);
            $width = (float) ($get('width') ?? 0);
            $height = (float) ($get('height') ?? 0);

            if ($roomId < 1 || $width <= 0 || $height <= 0 || $x < 0 || $y < 0 || $x + $width > 100.0001 || $y + $height > 100.0001) {
                continue;
            }

            $sides = [
                'top' => [$x, $y, $x + $width, $y],
                'right' => [$x + $width, $y, $x + $width, $y + $height],
                'bottom' => [$x, $y + $height, $x + $width, $y + $height],
                'left' => [$x, $y, $x, $y + $height],
            ];

            $review = $reviewsByRoom[$roomId] ?? [];
            foreach ($sides as $side => $coordinates) {
                $sideReview = is_array($review[$side] ?? null) ? $review[$side] : [];
                $status = $sideReview['status'] ?? 'uncertain';
                if (!in_array($status, ['confirmed', 'uncertain', 'not_wall'], true)) {
                    $status = 'uncertain';
                }

                $confidence = isset($sideReview['confidence']) && is_numeric($sideReview['confidence'])
                    ? max(0, min(1, (float) $sideReview['confidence']))
                    : 0.72;

                // Even if vision AI says not_wall, the user's data model requires
                // a full perimeter per Room. Flag it as a review item, don't drop it.
                if ($status === 'not_wall') {
                    $confidence = min($confidence, 0.45);
                }

                $reason = trim((string) ($sideReview['reason'] ?? ''));
                if ($status === 'not_wall') {
                    $reason = 'Perimeter Room tetap dipertahankan sesuai aturan pemetaan per-Room; AI visual menandai sisi ini untuk verifikasi admin.' . ($reason !== '' ? ' Catatan AI: ' . $reason : '');
                } elseif ($reason === '') {
                    $reason = 'Perimeter otomatis dari bounding box Room; verifikasi posisi fisik tetap diperlukan.';
                }

                $walls[] = [
                    'room_id' => $roomId,
                    'x1' => round($coordinates[0], 4),
                    'y1' => round($coordinates[1], 4),
                    'x2' => round($coordinates[2], 4),
                    'y2' => round($coordinates[3], 4),
                    'type' => 'room',
                    'side' => $side,
                    'confidence' => round($confidence, 2),
                    'reason' => $reason,
                    'source' => 'room_perimeter',
                    'validation' => $status,
                ];
            }
        }

        return $walls;
    }

    /**
     * Remove duplicate records for the same owner, but preserve overlapping
     * segments owned by different Rooms (shared walls intentionally have two rows).
     */
    public function deduplicate(array $walls, float $tolerance = 0.20): array
    {
        $result = [];
        foreach ($walls as $wall) {
            $duplicateIndex = null;
            foreach ($result as $index => $existing) {
                if (!$this->sameSegment($wall, $existing, $tolerance)) {
                    continue;
                }

                $wallRoomId = isset($wall['room_id']) ? (int) $wall['room_id'] : null;
                $existingRoomId = isset($existing['room_id']) ? (int) $existing['room_id'] : null;

                if ($wallRoomId !== null && $existingRoomId !== null && $wallRoomId !== $existingRoomId) {
                    continue;
                }

                $duplicateIndex = $index;
                break;
            }

            if ($duplicateIndex === null) {
                $result[] = $wall;
                continue;
            }

            $existing = $result[$duplicateIndex];
            // Prefer room-owned perimeter over an unowned AI extra on the same segment.
            if (($existing['room_id'] ?? null) === null && ($wall['room_id'] ?? null) !== null) {
                $result[$duplicateIndex] = $wall;
                continue;
            }
            if (($existing['room_id'] ?? null) !== null && ($wall['room_id'] ?? null) === null) {
                // Do not lose a Room owner because an unassigned extra has higher confidence.
                continue;
            }

            if ((float) ($wall['confidence'] ?? 0) > (float) ($existing['confidence'] ?? 0)) {
                $result[$duplicateIndex] = $wall;
            }
        }

        return $result;
    }

    private function sameSegment(array $a, array $b, float $tolerance): bool
    {
        $distance = static fn (float $x1, float $y1, float $x2, float $y2): float => hypot($x2 - $x1, $y2 - $y1);
        $direct = $distance((float) $a['x1'], (float) $a['y1'], (float) $b['x1'], (float) $b['y1']) <= $tolerance
            && $distance((float) $a['x2'], (float) $a['y2'], (float) $b['x2'], (float) $b['y2']) <= $tolerance;
        $reverse = $distance((float) $a['x1'], (float) $a['y1'], (float) $b['x2'], (float) $b['y2']) <= $tolerance
            && $distance((float) $a['x2'], (float) $a['y2'], (float) $b['x1'], (float) $b['y1']) <= $tolerance;

        return $direct || $reverse;
    }
}
