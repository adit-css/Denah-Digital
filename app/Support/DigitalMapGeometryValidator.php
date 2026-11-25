<?php

namespace App\Support;

use App\Models\Map;
use App\Models\MapElement;
use App\Models\Opening;
use App\Models\Door;
use App\Support\DigitalMapCanvasSettings;

/**
 * Pemeriksaan geometri non-destruktif untuk membantu admin menemukan
 * ketidakteraturan pada denah. Class ini hanya membaca data.
 */
class DigitalMapGeometryValidator
{
    private const WALL_JOIN_TOLERANCE = 14.0;
    private const OPENING_WALL_TOLERANCE = 24.0;

    public function validate(Map $map): array
    {
        $canvas = DigitalMapCanvasSettings::dimensions($map);
        $canvasWidth = (float) $canvas['width'];
        $canvasHeight = (float) $canvas['height'];
        $normalizedBounds = DigitalMapCanvasSettings::normalizedBounds($map);
        $maxRoomX = $normalizedBounds['max_x'];
        $maxRoomY = $normalizedBounds['max_y'];

        $rooms = $map->rooms()->orderBy('id')->get();
        $elements = $map->mapElements()->with('room')->orderBy('id')->get();
        $roomElements = $elements->where('type', 'room')->values();
        $wallElements = $elements->where('type', 'wall')->values();
        $openings = $map->openings()->with('room')->orderBy('id')->get();
        $doors = $map->doors()->with('room')->orderBy('id')->get();
        $legacyWalls = $map->walls()->with('room')->orderBy('id')->get();

        $issues = [];
        $wallSegments = [];
        $roomBoxes = [];

        // Room digital: ukuran, batas kanvas, dan pasangan yang saling tumpang tindih.
        foreach ($roomElements as $element) {
            $name = $element->room?->name ?: ($element->name ?: 'Room #' . $element->id);
            $floor = $element->room?->floor ?: ($element->floor ?: 'Lantai 1');
            $x = $this->number($element->x);
            $y = $this->number($element->y);
            $width = $this->number($element->width);
            $height = $this->number($element->height);

            if ($x === null || $y === null || $width === null || $height === null || $width <= 0 || $height <= 0) {
                $this->addIssue($issues, 'error', 'room_invalid_size', 'Ukuran Room tidak valid',
                    "{$name} memiliki posisi atau ukuran yang kosong/tidak valid.", 'map_element', $element->id, $floor);
                continue;
            }

            if ($x < 0 || $y < 0 || ($x + $width) > $canvasWidth || ($y + $height) > $canvasHeight) {
                $this->addIssue($issues, 'warning', 'room_outside_canvas', 'Room melewati batas denah',
                    "Sebagian area {$name} berada di luar kanvas {$canvasWidth} × {$canvasHeight}.", 'map_element', $element->id, $floor);
            }

            $roomBoxes[] = [
                'id' => $element->id,
                'room_id' => $element->room_id,
                'name' => $name,
                'floor' => $floor,
                'x' => $x,
                'y' => $y,
                'width' => $width,
                'height' => $height,
                'target_type' => 'map_element',
            ];
        }

        // Room yang belum punya elemen digital tetap dapat diperiksa dari koordinat lama
        // (persen 0–100) yang ditampilkan sebagai placeholder di editor.
        $digitalRoomIds = $roomElements->pluck('room_id')->filter()->map(fn ($id) => (int) $id)->all();
        foreach ($rooms->whereNotIn('id', $digitalRoomIds) as $room) {
            $legacyX = $this->number($room->x);
            $legacyY = $this->number($room->y);
            $legacyWidth = $this->number($room->width);
            $legacyHeight = $this->number($room->height);
            if ($legacyX === null || $legacyY === null || $legacyWidth === null || $legacyHeight === null
                || $legacyWidth <= 0 || $legacyHeight <= 0) {
                continue;
            }

            $name = $room->name ?: 'Room #' . $room->id;
            $floor = $room->floor ?: 'Lantai 1';
            if ($legacyX < 0 || $legacyY < 0 || ($legacyX + $legacyWidth) > $maxRoomX || ($legacyY + $legacyHeight) > $maxRoomY) {
                $this->addIssue($issues, 'warning', 'legacy_room_outside_canvas', 'Posisi Room lama melewati batas denah',
                    "Posisi lama {$name} berada sebagian di luar area denah.", 'room', $room->id, $floor);
            }

            $roomBoxes[] = [
                'id' => $room->id,
                'room_id' => $room->id,
                'name' => $name,
                'floor' => $floor,
                'x' => $legacyX * 12,
                'y' => $legacyY * 7,
                'width' => $legacyWidth * 12,
                'height' => $legacyHeight * 7,
                'target_type' => 'room',
            ];
        }

        for ($i = 0, $count = count($roomBoxes); $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $roomBoxes[$i];
                $b = $roomBoxes[$j];
                if ($a['floor'] !== $b['floor']) {
                    continue;
                }
                if ($a['room_id'] !== null && $a['room_id'] === $b['room_id']) {
                    continue;
                }

                $intersectionWidth = max(0, min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']));
                $intersectionHeight = max(0, min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']));
                $intersectionArea = $intersectionWidth * $intersectionHeight;
                $smallerArea = min($a['width'] * $a['height'], $b['width'] * $b['height']);
                $overlapRatio = $smallerArea > 0 ? $intersectionArea / $smallerArea : 0;

                // Hanya laporkan tumpang tindih yang cukup besar; garis batas yang bersinggungan tidak dihitung.
                if ($intersectionArea >= 36 && $overlapRatio >= 0.10) {
                    $this->addIssue($issues, 'warning', 'room_overlap', 'Dua Room saling bertumpuk',
                        "{$a['name']} bertumpuk dengan {$b['name']} pada {$a['floor']}.",
                        $a['target_type'], $a['id'], $a['floor']);
                }
            }
        }

        // Wall digital. Garis dua titik diperiksa sambungannya; polygon beberapa titik
        // dianggap satu bentuk yang memang saling tersambung.
        foreach ($wallElements as $element) {
            $points = $this->normalisePoints($element->points);
            $floor = $element->floor ?: 'Lantai 1';
            if (count($points) < 2) {
                $this->addIssue($issues, 'error', 'wall_invalid_points', 'Wall tidak memiliki dua titik',
                    "Wall #{$element->id} tidak memiliki koordinat yang cukup untuk digambar.",
                    'map_element', $element->id, $floor);
                continue;
            }

            foreach ($points as $point) {
                if ($point[0] < 0 || $point[0] > $canvasWidth || $point[1] < 0 || $point[1] > $canvasHeight) {
                    $this->addIssue($issues, 'warning', 'wall_outside_canvas', 'Wall melewati batas denah',
                        "Sebagian koordinat Wall #{$element->id} berada di luar kanvas.",
                        'map_element', $element->id, $floor);
                    break;
                }
            }

            $pairs = count($points) === 2 ? [[$points[0], $points[1]]] : $this->closedPairs($points);
            foreach ($pairs as $pair) {
                $length = hypot($pair[1][0] - $pair[0][0], $pair[1][1] - $pair[0][1]);
                if ($length < 0.75) {
                    $this->addIssue($issues, 'error', 'wall_zero_length', 'Wall terlalu pendek',
                        "Wall #{$element->id} memiliki dua titik yang hampir sama.",
                        'map_element', $element->id, $floor);
                    continue;
                }
                $wallSegments[] = [
                    'key' => 'map_element:' . $element->id,
                    'target_type' => 'map_element',
                    'target_id' => $element->id,
                    'floor' => $floor,
                    'a' => $pair[0],
                    'b' => $pair[1],
                ];
            }
        }

        // Wall dari tabel analisis AI memakai koordinat persen 0–100.
        foreach ($legacyWalls as $wall) {
            $a = [$this->number($wall->x1) * 12, $this->number($wall->y1) * 7];
            $b = [$this->number($wall->x2) * 12, $this->number($wall->y2) * 7];
            $wallSegments[] = [
                'key' => 'wall:' . $wall->id,
                'target_type' => 'wall',
                'target_id' => $wall->id,
                'floor' => $wall->room?->floor ?: 'Lantai 1',
                'a' => $a,
                'b' => $b,
            ];
        }

        // Ujung garis Wall yang tidak bertemu segmen lain ditampilkan sebagai saran,
        // bukan error, karena ujung dinding kadang memang berhenti di pintu/bukaan.
        if (count($wallSegments) > 1) {
            $reported = [];
            foreach ($wallSegments as $segment) {
                if ($segment['target_type'] !== 'map_element') {
                    continue;
                }
                $element = $wallElements->firstWhere('id', $segment['target_id']);
                if (!$element || count($this->normalisePoints($element->points)) !== 2) {
                    continue;
                }
                $loose = 0;
                foreach ([$segment['a'], $segment['b']] as $endpoint) {
                    $nearest = INF;
                    foreach ($wallSegments as $other) {
                        if ($other['key'] === $segment['key']) {
                            continue;
                        }
                        if ($other['floor'] !== $segment['floor']) {
                            continue;
                        }
                        $nearest = min($nearest, $this->pointToSegmentDistance($endpoint, $other['a'], $other['b']));
                    }
                    if ($nearest > self::WALL_JOIN_TOLERANCE) {
                        $loose++;
                    }
                }
                if ($loose > 0 && !isset($reported[$segment['target_id']])) {
                    $reported[$segment['target_id']] = true;
                    $this->addIssue($issues, 'info', 'wall_endpoint_unjoined', 'Ujung Wall belum bertemu Wall lain',
                        "{$loose} ujung pada Wall #{$segment['target_id']} tidak terdeteksi tersambung. Periksa apakah memang perlu disambungkan.",
                        'map_element', $segment['target_id'], $segment['floor']);
                }
            }
        }

        // Door dan Opening: periksa apakah titik tengahnya cukup dekat dengan garis Wall.
        foreach ($openings as $opening) {
            $point = $this->openingCenter($opening);
            if (!$point) {
                $this->addIssue($issues, 'error', 'opening_invalid_geometry', 'Opening tidak memiliki koordinat valid',
                    "Opening #{$opening->id} tidak memiliki posisi yang dapat diperiksa.",
                    'opening', $opening->id, $opening->room?->floor ?: 'Lantai 1');
                continue;
            }
            $this->checkAccessOnWall($issues, $wallSegments, $point, 'opening', $opening->id,
                'Opening #' . $opening->id, $opening->room?->floor ?: 'Lantai 1');
        }

        foreach ($doors as $door) {
            $point = $this->segmentCenter($door->x1, $door->y1, $door->x2, $door->y2, 12, 7);
            if (!$point) {
                $this->addIssue($issues, 'error', 'door_invalid_geometry', 'Door tidak memiliki koordinat valid',
                    "Door #{$door->id} tidak memiliki posisi yang dapat diperiksa.",
                    'door', $door->id, $door->room?->floor ?: 'Lantai 1');
                continue;
            }
            $this->checkAccessOnWall($issues, $wallSegments, $point, 'door', $door->id,
                'Door #' . $door->id, $door->room?->floor ?: 'Lantai 1');
        }

        // Room yang masih memakai posisi lama dihitung terpisah, karena tidak selalu salah:
        // admin mungkin memang belum menggambar geometry digitalnya.
        $roomsWithoutDigitalGeometry = $rooms->whereNotIn('id', $digitalRoomIds)->count();
        if ($roomsWithoutDigitalGeometry > 0) {
            $this->addIssue($issues, 'info', 'rooms_without_digital_geometry', 'Room belum memiliki geometry digital',
                "{$roomsWithoutDigitalGeometry} Room masih menggunakan posisi lama atau belum digambar di Editor Digital.",
                null, null, null);
        }

        $severityRank = ['error' => 0, 'warning' => 1, 'info' => 2];
        usort($issues, fn ($a, $b) => ($severityRank[$a['severity']] ?? 9) <=> ($severityRank[$b['severity']] ?? 9));

        $summary = [
            'errors' => count(array_filter($issues, fn ($issue) => $issue['severity'] === 'error')),
            'warnings' => count(array_filter($issues, fn ($issue) => $issue['severity'] === 'warning')),
            'info' => count(array_filter($issues, fn ($issue) => $issue['severity'] === 'info')),
            'rooms' => $rooms->count(),
            'digital_rooms' => $roomElements->count(),
            'walls' => $wallElements->count() + $legacyWalls->count(),
            'openings' => $openings->count(),
            'doors' => $doors->count(),
        ];

        return [
            'summary' => $summary,
            'issues' => array_slice($issues, 0, 100),
            'truncated' => count($issues) > 100,
        ];
    }

    private function checkAccessOnWall(array &$issues, array $wallSegments, array $point, string $targetType, int $id, string $label, string $floor): void
    {
        if ($wallSegments === []) {
            return;
        }

        $nearest = INF;
        foreach ($wallSegments as $segment) {
            if ($segment['floor'] !== $floor) {
                continue;
            }
            $nearest = min($nearest, $this->pointToSegmentDistance($point, $segment['a'], $segment['b']));
        }

        // Bila belum ada Wall di lantai tersebut, jangan memberi peringatan yang menyesatkan.
        if (!is_finite($nearest)) {
            return;
        }

        if ($nearest > self::OPENING_WALL_TOLERANCE) {
            $this->addIssue($issues, 'warning', $targetType . '_far_from_wall', $label . ' jauh dari Wall',
                "Posisi {$label} sekitar " . round($nearest, 1) . " unit dari Wall terdekat. Pastikan pintu/bukaan memang berada pada dinding.",
                $targetType, $id, $floor);
        }
    }

    private function openingCenter(Opening $opening): ?array
    {
        if ($this->number($opening->x1) !== null && $this->number($opening->y1) !== null
            && $this->number($opening->x2) !== null && $this->number($opening->y2) !== null) {
            return $this->segmentCenter($opening->x1, $opening->y1, $opening->x2, $opening->y2, 12, 7);
        }

        if ($this->number($opening->x) === null || $this->number($opening->y) === null) {
            return null;
        }

        return [(float) $opening->x * 12, (float) $opening->y * 7];
    }

    private function segmentCenter(mixed $x1, mixed $y1, mixed $x2, mixed $y2, float $scaleX, float $scaleY): ?array
    {
        $values = [$this->number($x1), $this->number($y1), $this->number($x2), $this->number($y2)];
        if (in_array(null, $values, true)) {
            return null;
        }

        return [((float) $values[0] + (float) $values[2]) * 0.5 * $scaleX,
            ((float) $values[1] + (float) $values[3]) * 0.5 * $scaleY];
    }

    private function normalisePoints(mixed $points): array
    {
        if (!is_array($points)) {
            return [];
        }

        $normalised = [];
        foreach ($points as $point) {
            if (!is_array($point)) {
                return [];
            }
            $x = $this->number($point[0] ?? $point['x'] ?? null);
            $y = $this->number($point[1] ?? $point['y'] ?? null);
            if ($x === null || $y === null) {
                return [];
            }
            $normalised[] = [$x, $y];
        }
        return $normalised;
    }

    private function closedPairs(array $points): array
    {
        $pairs = [];
        for ($index = 0; $index < count($points); $index++) {
            $next = ($index + 1) % count($points);
            $pairs[] = [$points[$index], $points[$next]];
        }
        return $pairs;
    }

    private function pointToSegmentDistance(array $point, array $a, array $b): float
    {
        $dx = $b[0] - $a[0];
        $dy = $b[1] - $a[1];
        $lengthSquared = ($dx * $dx) + ($dy * $dy);
        if ($lengthSquared <= 0.000001) {
            return hypot($point[0] - $a[0], $point[1] - $a[1]);
        }

        $t = (($point[0] - $a[0]) * $dx + ($point[1] - $a[1]) * $dy) / $lengthSquared;
        $t = max(0, min(1, $t));
        $projection = [$a[0] + ($t * $dx), $a[1] + ($t * $dy)];
        return hypot($point[0] - $projection[0], $point[1] - $projection[1]);
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    private function addIssue(array &$issues, string $severity, string $code, string $title, string $message, ?string $targetType, ?int $targetId, ?string $floor): void
    {
        $issues[] = [
            'severity' => $severity,
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'floor' => $floor,
        ];
    }
}
