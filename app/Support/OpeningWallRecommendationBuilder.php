<?php

namespace App\Support;

/**
 * Builds conservative Opening position suggestions from persisted Room/Wall
 * relationships. These are geometry recommendations, not visual detections.
 */
class OpeningWallRecommendationBuilder
{
    private const PARALLEL_ANGLE_TOLERANCE_DEGREES = 8.0;
    private const DOUBLE_WALL_DISTANCE = 0.65;
    private const NEARBY_WALL_MIN_DISTANCE = 0.15;
    private const NEARBY_WALL_DISTANCE = 3.0;
    private const MIN_OVERLAP = 1.25;

    /** @var array<string, mixed> */
    private array $lastDiagnostics = [];

    /** @var array<string, mixed> */
    private array $lastSearchDiagnostics = [];

    /**
     * @param array<int, array<string, mixed>> $rooms
     * @param array<int, array<string, mixed>> $walls
     * @return array<int, array<string, mixed>>
     */
    public function build(array $rooms, array $walls): array
    {
        $roomById = [];
        foreach ($rooms as $room) {
            if (isset($room['id'])) {
                $roomById[(int) $room['id']] = $room;
            }
        }

        $recommendations = [];
        $notRecommended = [];
        $requiredRoomCount = 0;
        $roomsWithoutGeometry = 0;
        $roomsWithoutOwnedWalls = 0;
        $roomsWithoutUsablePerimeter = 0;
        $roomsWithFourSidedPerimeter = 0;
        $defaultPerimeterRecommendations = 0;

        foreach ($roomById as $roomId => $room) {
            $label = (string) ($room['name'] ?? $room['code'] ?? ('Room #' . $roomId));
            $floor = $this->floorNumber($room['floor'] ?? null);
            $bounds = $this->roomBounds($room);

            $ownedWalls = $bounds !== null
                ? array_values(array_filter(
                    $walls,
                    static fn (array $wall): bool => isset($wall['room_id']) && (int) $wall['room_id'] === $roomId
                ))
                : [];
            $usableWalls = $bounds !== null
                ? array_values(array_filter(
                    $ownedWalls,
                    fn (array $wall): bool => $this->wallSide($wall, $bounds) !== null
                ))
                : [];
            $availableSides = $bounds !== null
                ? array_values(array_unique(array_filter(array_map(
                    fn (array $wall): ?string => $this->wallSide($wall, $bounds),
                    $usableWalls
                ))))
                : [];
            $hasFourSidedPerimeter = count(array_intersect(
                ['top', 'right', 'bottom', 'left'],
                $availableSides
            )) === 4;

            // A normal enclosed room with four saved perimeter sides is treated
            // as requiring an initial door candidate even when an old explicit
            // requires_door=false flag exists. Clearly open/exterior areas remain
            // excluded by their labels unless explicitly forced true.
            if (!$this->roomRequiresDoor($room, $hasFourSidedPerimeter)) {
                continue;
            }

            $requiredRoomCount++;
            if ($bounds === null) {
                $roomsWithoutGeometry++;
                $notRecommended[] = [
                    'room_id' => $roomId,
                    'room_label' => $label,
                    'floor' => $room['floor'] ?? null,
                    'reason' => 'invalid_room_geometry',
                    'owned_wall_count' => 0,
                ];
                continue;
            }

            if ($ownedWalls === []) {
                $roomsWithoutOwnedWalls++;
                $notRecommended[] = [
                    'room_id' => $roomId,
                    'room_label' => $label,
                    'floor' => $room['floor'] ?? null,
                    'reason' => 'no_owned_walls',
                    'owned_wall_count' => 0,
                ];
                continue;
            }

            if ($usableWalls === []) {
                $roomsWithoutUsablePerimeter++;
                $notRecommended[] = [
                    'room_id' => $roomId,
                    'room_label' => $label,
                    'floor' => $room['floor'] ?? null,
                    'reason' => 'no_usable_perimeter_wall',
                    'owned_wall_count' => count($ownedWalls),
                ];
                continue;
            }

            if ($hasFourSidedPerimeter) {
                $roomsWithFourSidedPerimeter++;
            }

            // Prefer strong, existing geometric clues first. If none exists,
            // every complete four-sided Room still receives one editable door
            // candidate so the user can manually remove a false positive.
            $best = $floor === 2
                ? $this->recommendFromFloorTwoPair($room, $bounds, $usableWalls, $roomById, $walls)
                : null;

            if ($best === null) {
                $best = $this->recommendFromNearbyWall($room, $bounds, $usableWalls, $roomById, $walls);
            }

            if ($best === null && $hasFourSidedPerimeter) {
                $best = $this->recommendFromDefaultPerimeter($room, $bounds, $usableWalls, $roomById, $walls);
                if ($best !== null) {
                    $defaultPerimeterRecommendations++;
                }
            }

            if ($best === null) {
                $notRecommended[] = [
                    'room_id' => $roomId,
                    'room_label' => $label,
                    'floor' => $room['floor'] ?? null,
                    'reason' => $hasFourSidedPerimeter
                        ? 'no_default_perimeter_side_available'
                        : 'incomplete_four_sided_perimeter',
                    'owned_wall_count' => count($usableWalls),
                    'available_sides' => $availableSides,
                    'search' => $this->lastSearchDiagnostics,
                ];
                continue;
            }

            $recommendations[] = $this->toOpeningCandidate($room, $best);
        }

        // Every eligible Room represents its own entrance. Two Rooms facing
        // the same corridor may legitimately have separate doors, so reciprocal
        // nearby-wall recommendations are no longer suppressed.
        $finalRecommendations = $recommendations;
        $kindCounts = [];
        $selectedDetails = [];
        foreach ($finalRecommendations as $candidate) {
            $kind = (string) ($candidate['recommendation_kind'] ?? 'unknown');
            $kindCounts[$kind] = ($kindCounts[$kind] ?? 0) + 1;
            $selectedDetails[] = [
                'room_id' => $candidate['room_id'],
                'room_label' => $candidate['room_label'],
                'floor' => $candidate['floor'],
                'wall_id' => $candidate['wall_id'],
                'side' => $candidate['side'],
                'support_room_id' => $candidate['support_room_id'],
                'support_wall_id' => $candidate['support_wall_id'],
                'support_floor' => $candidate['support_floor'] ?? null,
                'recommendation_kind' => $kind,
                'x' => $candidate['x'],
                'y' => $candidate['y'],
                'reason' => $candidate['reason'],
            ];
        }

        $this->lastDiagnostics = [
            'rooms_total' => count($roomById),
            'rooms_requiring_door' => $requiredRoomCount,
            'rooms_recommended_before_reciprocal_filter' => count($recommendations),
            'rooms_recommended_final' => count($finalRecommendations),
            'reciprocal_suggestions_suppressed' => count($recommendations) - count($finalRecommendations),
            'rooms_without_geometry' => $roomsWithoutGeometry,
            'rooms_without_owned_walls' => $roomsWithoutOwnedWalls,
            'rooms_without_usable_perimeter' => $roomsWithoutUsablePerimeter,
            'rooms_with_four_sided_perimeter' => $roomsWithFourSidedPerimeter,
            'rooms_recommended_by_default_perimeter' => $defaultPerimeterRecommendations,
            'rooms_requiring_door_without_recommendation' => count($notRecommended),
            'recommendation_kind_counts' => $kindCounts,
            'selected_candidates' => $selectedDetails,
            'rooms_without_recommendation' => $notRecommended,
        ];

        return $finalRecommendations;
    }

    /**
     * Diagnostics explain why door-requiring Rooms did not receive a geometry
     * recommendation. They are returned with the analysis response for tuning
     * against the actual saved Room/Wall geometry.
     *
     * @return array<string, mixed>
     */
    public function diagnostics(): array
    {
        return $this->lastDiagnostics;
    }

    /**
     * A neighboring room can help identify an access side, but an open area
     * or a same-category sanitary room must not be treated as a doorway target.
     */
    private function canUseAsSupportingRoom(array $candidateRoom, array $supportRoom): bool
    {
        $supportLabel = mb_strtolower(implode(' ', array_filter([
            (string) ($supportRoom['name'] ?? ''),
            (string) ($supportRoom['code'] ?? ''),
            (string) ($supportRoom['function'] ?? ''),
        ])), 'UTF-8');

        // A gate is useful only for a guard post or another explicitly
        // entrance-related room. It must not become a generic support wall.
        $isGate = preg_match('/gerbang|pintu masuk|pintu keluar/i', $supportLabel) === 1;
        if ($isGate) {
            $candidateLabel = mb_strtolower(implode(' ', array_filter([
                (string) ($candidateRoom['name'] ?? ''),
                (string) ($candidateRoom['code'] ?? ''),
                (string) ($candidateRoom['function'] ?? ''),
            ])), 'UTF-8');

            return preg_match(
                '/pos satpam|pos jaga|pos keamanan|lobby|foyer|ruang tunggu|resepsionis|pintu masuk|pintu keluar|area penerima/i',
                $candidateLabel
            ) === 1;
        }

        if (preg_match(
            '/lapangan|taman|parkir|padmasana|tugu|bak sampah|halaman|upacara|basket|area terbuka|jalan|kebun|koridor/i',
            $supportLabel
        ) === 1) {
            return false;
        }

        // A WC should not receive a door recommendation toward another WC cubicle/room.
        if ($this->isSanitaryRoom($candidateRoom) && $this->isSanitaryRoom($supportRoom)) {
            return false;
        }

        return true;
    }

    private function isSanitaryRoom(array $room): bool
    {
        $label = mb_strtolower(implode(' ', array_filter([
            (string) ($room['name'] ?? ''),
            (string) ($room['code'] ?? ''),
            (string) ($room['function'] ?? ''),
        ])), 'UTF-8');

        return preg_match('/(^|[^a-z])(wc|toilet|kamar mandi|urinoir|lavatory)([^a-z]|$)/iu', $label) === 1;
    }

    private function roomRequiresDoor(array $room, bool $hasFourSidedPerimeter = false): bool
    {
        $hasExplicitValue = array_key_exists('requires_door', $room) && $room['requires_door'] !== null;
        $explicitValue = $hasExplicitValue
            ? filter_var($room['requires_door'], FILTER_VALIDATE_BOOLEAN)
            : null;

        if ($explicitValue === true) {
            return true;
        }

        $name = mb_strtolower(implode(' ', array_filter([
            (string) ($room['name'] ?? ''),
            (string) ($room['code'] ?? ''),
            (string) ($room['function'] ?? ''),
        ])), 'UTF-8');
        $isOpenOrExteriorArea = preg_match(
            '/lapangan|taman|parkir|padmasana|tugu|gerbang|bak sampah|halaman|upacara|basket|area terbuka|koridor|jalan/i',
            $name
        ) === 1;

        if ($isOpenOrExteriorArea) {
            return false;
        }

        // Four valid sides are now the user's primary rule for an enclosed
        // room: assume one initial door and allow manual deletion afterwards.
        if ($hasFourSidedPerimeter) {
            return true;
        }

        return $explicitValue !== false;
    }

    private function roomBounds(array $room): ?array
    {
        foreach (['x', 'y', 'w', 'h'] as $key) {
            if (!isset($room[$key]) || !is_numeric($room[$key]) || !is_finite((float) $room[$key])) {
                return null;
            }
        }

        $bounds = [
            'left' => (float) $room['x'],
            'top' => (float) $room['y'],
            'right' => (float) $room['x'] + (float) $room['w'],
            'bottom' => (float) $room['y'] + (float) $room['h'],
        ];

        if ($bounds['right'] <= $bounds['left'] || $bounds['bottom'] <= $bounds['top']) {
            return null;
        }

        return $bounds;
    }

    private function roomRectanglesOverlap(array $first, array $second): bool
    {
        $overlapX = min($first['right'], $second['right']) - max($first['left'], $second['left']);
        $overlapY = min($first['bottom'], $second['bottom']) - max($first['top'], $second['top']);

        // A zero-width/height intersection is a shared edge, not an overlapping
        // room footprint. Any material overlap makes the other floor's wall an
        // unreliable corridor reference in this combined floor-plan drawing.
        return $overlapX > 0.10 && $overlapY > 0.10;
    }

    private function floorNumber(mixed $floor): ?int
    {
        if (!is_string($floor) || trim($floor) === '') {
            return null;
        }

        if (preg_match('/(?:LT\.?\s*|LANTAI\s*|^)(\d+)/iu', trim($floor), $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function recommendFromFloorTwoPair(
        array $room,
        array $bounds,
        array $ownedWalls,
        array $roomById,
        array $walls
    ): ?array {
        $best = null;
        $stats = [
            'method' => 'floor2_double_wall',
            'support_walls_checked' => 0,
            'support_floor_mismatch' => 0,
            'support_room_filtered' => 0,
            'support_room_invalid_geometry' => 0,
            'support_rooms_overlap_in_plan' => 0,
            'wall_side_not_opposite' => 0,
            'not_parallel_or_no_overlap' => 0,
            'double_wall_distance_too_large' => 0,
            'overlap_too_short' => 0,
            'overlap_ratio_too_low' => 0,
            'eligible_pairs' => 0,
            'closest_pair' => null,
        ];

        foreach ($ownedWalls as $ownWall) {
            $side = $this->wallSide($ownWall, $bounds);
            if ($side === null) {
                continue;
            }

            foreach ($walls as $otherWall) {
                $otherRoomId = isset($otherWall['room_id']) ? (int) $otherWall['room_id'] : null;
                if ($otherRoomId === null || $otherRoomId === (int) $room['id']) {
                    continue;
                }
                $stats['support_walls_checked']++;

                $otherRoom = $roomById[$otherRoomId] ?? null;
                if ($otherRoom === null || $this->floorNumber($otherRoom['floor'] ?? null) !== 1) {
                    $stats['support_floor_mismatch']++;
                    continue;
                }
                if (!$this->canUseAsSupportingRoom($room, $otherRoom)) {
                    $stats['support_room_filtered']++;
                    continue;
                }

                $otherBounds = $this->roomBounds($otherRoom);
                if ($otherBounds === null) {
                    $stats['support_room_invalid_geometry']++;
                    continue;
                }
                if ($this->roomRectanglesOverlap($bounds, $otherBounds)) {
                    $stats['support_rooms_overlap_in_plan']++;
                    continue;
                }
                $otherSide = $this->wallSide($otherWall, $otherBounds);
                if (!$this->areOppositeSides($side, $otherSide)) {
                    $stats['wall_side_not_opposite']++;
                    continue;
                }

                $metrics = $this->segmentPairMetrics($ownWall, $otherWall);
                if ($metrics === null) {
                    $stats['not_parallel_or_no_overlap']++;
                    continue;
                }

                $pairSummary = [
                    'room_id' => (int) $room['id'],
                    'wall_id' => (int) ($ownWall['id'] ?? 0),
                    'side' => $side,
                    'support_room_id' => $otherRoomId,
                    'support_wall_id' => (int) ($otherWall['id'] ?? 0),
                    'support_side' => $otherSide,
                    'distance' => round($metrics['distance'], 4),
                    'overlap' => round($metrics['overlap'], 4),
                    'overlap_ratio' => round($metrics['overlap_ratio'], 4),
                ];
                if ($stats['closest_pair'] === null
                    || $metrics['distance'] < $stats['closest_pair']['distance']) {
                    $stats['closest_pair'] = $pairSummary;
                }

                if ($metrics['distance'] > self::DOUBLE_WALL_DISTANCE) {
                    $stats['double_wall_distance_too_large']++;
                    continue;
                }
                if ($metrics['overlap'] < self::MIN_OVERLAP) {
                    $stats['overlap_too_short']++;
                    continue;
                }
                if ($metrics['overlap_ratio'] < 0.50) {
                    $stats['overlap_ratio_too_low']++;
                    continue;
                }

                $stats['eligible_pairs']++;
                $candidate = [
                    'wall' => $ownWall,
                    'side' => $side,
                    'x' => $metrics['midpoint_x'],
                    'y' => $metrics['midpoint_y'],
                    'span' => $metrics['overlap'],
                    'support_wall_id' => (int) $otherWall['id'],
                    'support_room_id' => $otherRoomId,
                    'support_room_name' => (string) ($otherRoom['name'] ?? $otherRoom['code'] ?? ('Room #' . $otherRoomId)),
                    'distance' => $metrics['distance'],
                    'kind' => 'floor2_double_wall',
                    'score' => $metrics['distance'] - min(20.0, $metrics['overlap']) * 0.01,
                ];

                if ($best === null || $candidate['score'] < $best['score']) {
                    $best = $candidate;
                }
            }
        }

        $this->lastSearchDiagnostics = $stats;
        return $best;
    }

    private function recommendFromNearbyWall(
        array $room,
        array $bounds,
        array $ownedWalls,
        array $roomById,
        array $walls
    ): ?array {
        $best = null;
        $roomFloor = $this->floorNumber($room['floor'] ?? null);
        $stats = [
            'method' => 'nearby_outer_wall',
            'support_walls_checked' => 0,
            'support_floor_mismatch' => 0,
            'same_floor_support_pairs' => 0,
            'cross_floor_support_pairs' => 0,
            'unknown_floor_support_pairs' => 0,
            'support_room_filtered' => 0,
            'support_rooms_overlap_in_plan' => 0,
            'not_parallel_or_no_overlap' => 0,
            'wall_pair_distance_too_large' => 0,
            'overlap_too_short' => 0,
            'overlap_ratio_too_low' => 0,
            'wall_gap_outside_range' => 0,
            'eligible_pairs' => 0,
            'closest_pair' => null,
        ];

        foreach ($ownedWalls as $ownWall) {
            $side = $this->wallSide($ownWall, $bounds);
            if ($side === null) {
                continue;
            }

            foreach ($walls as $otherWall) {
                $otherRoomId = isset($otherWall['room_id']) ? (int) $otherWall['room_id'] : null;
                if ($otherRoomId === (int) $room['id']) {
                    continue;
                }
                $stats['support_walls_checked']++;

                $otherRoom = $otherRoomId !== null ? ($roomById[$otherRoomId] ?? null) : null;
                $otherFloor = $otherRoom !== null
                    ? $this->floorNumber($otherRoom['floor'] ?? null)
                    : null;
                if ($otherRoomId !== null && $otherRoom === null) {
                    $stats['support_room_filtered']++;
                    continue;
                }
                if ($otherRoom !== null) {
                    // For non-floor-2 Rooms, the useful corridor/offset Wall may
                    // belong to either stored floor. A cross-floor Wall is only
                    // considered when it is genuinely offset from this Room's
                    // edge (the exact/near-exact double-wall case is filtered by
                    // externalWallGap below). Prefer same-floor support in scoring,
                    // but do not discard a valid opposite-floor nearby Wall.
                    if ($roomFloor !== null && $otherFloor !== null) {
                        if ($otherFloor === $roomFloor) {
                            $stats['same_floor_support_pairs']++;
                        } else {
                            $stats['cross_floor_support_pairs']++;
                        }
                    } else {
                        $stats['unknown_floor_support_pairs']++;
                    }
                    if (!$this->canUseAsSupportingRoom($room, $otherRoom)) {
                        $stats['support_room_filtered']++;
                        continue;
                    }
                    $otherBounds = $this->roomBounds($otherRoom);
                    if ($otherBounds === null || $this->roomRectanglesOverlap($bounds, $otherBounds)) {
                        $stats['support_rooms_overlap_in_plan']++;
                        continue;
                    }
                }

                $metrics = $this->segmentPairMetrics($ownWall, $otherWall);
                if ($metrics === null) {
                    $stats['not_parallel_or_no_overlap']++;
                    continue;
                }
                if ($metrics['distance'] > self::NEARBY_WALL_DISTANCE) {
                    $stats['wall_pair_distance_too_large']++;
                    continue;
                }
                if ($metrics['overlap'] < self::MIN_OVERLAP) {
                    $stats['overlap_too_short']++;
                    continue;
                }
                if ($metrics['overlap_ratio'] < 0.35) {
                    $stats['overlap_ratio_too_low']++;
                    continue;
                }

                $external = $this->externalWallGap($otherWall, $bounds, $side);
                if ($external === null
                    || $external < self::NEARBY_WALL_MIN_DISTANCE
                    || $external > self::NEARBY_WALL_DISTANCE) {
                    $stats['wall_gap_outside_range']++;
                    if (is_numeric($external)
                        && ($stats['closest_pair'] === null || $external < $stats['closest_pair']['external_gap'])) {
                        $stats['closest_pair'] = [
                            'room_id' => (int) $room['id'],
                            'wall_id' => (int) ($ownWall['id'] ?? 0),
                            'side' => $side,
                            'support_room_id' => $otherRoomId,
                            'support_wall_id' => (int) ($otherWall['id'] ?? 0),
                            'external_gap' => round($external, 4),
                            'segment_distance' => round($metrics['distance'], 4),
                            'overlap' => round($metrics['overlap'], 4),
                        ];
                    }
                    continue;
                }

                $stats['eligible_pairs']++;
                $candidate = [
                    'wall' => $ownWall,
                    'side' => $side,
                    // The Opening remains anchored to this Room's own perimeter
                    // Wall; the nearby Wall is only used to rank the likely side.
                    'x' => $metrics['midpoint_x'],
                    'y' => $metrics['midpoint_y'],
                    'span' => $metrics['overlap'],
                    'support_wall_id' => (int) ($otherWall['id'] ?? 0),
                    'support_room_id' => $otherRoomId,
                    'support_room_name' => $otherRoom !== null
                        ? (string) ($otherRoom['name'] ?? $otherRoom['code'] ?? ('Room #' . $otherRoomId))
                        : 'Wall umum',
                    'support_floor' => $otherRoom['floor'] ?? null,
                    'distance' => $external,
                    'kind' => 'nearby_outer_wall',
                    // Same-floor support wins when both options are similarly
                    // placed; a genuinely nearby opposite-floor Wall remains a
                    // valid fallback instead of leaving every floor-1 Room empty.
                    'score' => $external
                        + ($metrics['distance'] * 0.25)
                        + (($roomFloor !== null && $otherFloor !== null && $otherFloor !== $roomFloor) ? 0.35 : 0.0)
                        - min(20.0, $metrics['overlap']) * 0.01,
                ];

                if ($best === null || $candidate['score'] < $best['score']) {
                    $best = $candidate;
                }
            }
        }

        $this->lastSearchDiagnostics = $stats;
        return $best;
    }

    /**
     * Selects a deterministic first-door position from a Room's own four
     * perimeter Walls when neither a floor-pair nor a nearby corridor Wall
     * provides a strong clue. This deliberately favors a usable candidate
     * over leaving the Room empty; the user can delete a false positive.
     *
     * Priority:
     * - a parallel Wall across a modest open gap (likely corridor/access);
     * - an exposed side rather than a directly shared Room boundary;
     * - a stable perimeter fallback, preferring the longest available segment.
     */
    private function recommendFromDefaultPerimeter(
        array $room,
        array $bounds,
        array $ownedWalls,
        array $roomById,
        array $walls
    ): ?array {
        $best = null;
        $roomFloor = $this->floorNumber($room['floor'] ?? null);
        $stats = [
            'method' => 'four_sided_perimeter_fallback',
            'support_walls_checked' => 0,
            'eligible_corridor_sides' => 0,
            'directly_shared_sides' => 0,
            'unmatched_sides' => 0,
            'selected_side' => null,
        ];

        foreach ($ownedWalls as $ownWall) {
            $side = $this->wallSide($ownWall, $bounds);
            if ($side === null || !isset($ownWall['x1'], $ownWall['y1'], $ownWall['x2'], $ownWall['y2'])) {
                continue;
            }

            $ownLength = hypot(
                (float) $ownWall['x2'] - (float) $ownWall['x1'],
                (float) $ownWall['y2'] - (float) $ownWall['y1']
            );
            if ($ownLength <= 0.000001) {
                continue;
            }

            // A neutral side is preferable to a wall known to be shared with
            // another room. Longer wall segments win only as a final tie-break.
            $sideTieBreak = match ($side) {
                'bottom' => 0.00,
                'left' => 0.01,
                'right' => 0.02,
                'top' => 0.03,
                default => 0.04,
            };
            $sideScore = 5.0 - (min($ownLength, 20.0) * 0.01) + $sideTieBreak;
            $support = null;
            $sideHasSharedBoundary = false;

            foreach ($walls as $otherWall) {
                $otherRoomId = isset($otherWall['room_id']) ? (int) $otherWall['room_id'] : null;
                if ($otherRoomId === (int) $room['id']) {
                    continue;
                }
                $stats['support_walls_checked']++;

                $otherRoom = $otherRoomId !== null ? ($roomById[$otherRoomId] ?? null) : null;
                if ($otherRoomId !== null && $otherRoom === null) {
                    continue;
                }
                if ($otherRoom !== null) {
                    if (!$this->canUseAsSupportingRoom($room, $otherRoom)) {
                        continue;
                    }
                    $otherBounds = $this->roomBounds($otherRoom);
                    if ($otherBounds === null || $this->roomRectanglesOverlap($bounds, $otherBounds)) {
                        continue;
                    }
                }

                $metrics = $this->segmentPairMetrics($ownWall, $otherWall);
                if ($metrics === null || $metrics['overlap'] < self::MIN_OVERLAP) {
                    continue;
                }

                $gap = $this->externalWallGap($otherWall, $bounds, $side);
                if ($gap === null) {
                    continue;
                }

                $crossFloorPenalty = 0.0;
                $otherFloor = $otherRoom !== null
                    ? $this->floorNumber($otherRoom['floor'] ?? null)
                    : null;
                if ($roomFloor !== null && $otherFloor !== null && $roomFloor !== $otherFloor) {
                    $crossFloorPenalty = 0.20;
                }

                if ($gap < self::NEARBY_WALL_MIN_DISTANCE) {
                    // Zero/near-zero gap means the side is a shared boundary,
                    // not an open approach. Keep it as a last-resort option.
                    $sideHasSharedBoundary = true;
                    $candidateScore = 9.0 + ($metrics['distance'] * 0.25)
                        - (min(20.0, $metrics['overlap']) * 0.01);
                } else {
                    // A modest gap with parallel overlap is the strongest
                    // geometry-only hint for a corridor or access approach.
                    $candidateScore = 1.5 + ($gap * 0.35)
                        + ($metrics['distance'] * 0.15)
                        + $crossFloorPenalty
                        - (min(20.0, $metrics['overlap']) * 0.02);
                }

                if ($support === null || $candidateScore < $support['score']) {
                    $support = [
                        'score' => $candidateScore,
                        'wall' => $otherWall,
                        'room' => $otherRoom,
                        'room_id' => $otherRoomId,
                        'gap' => $gap,
                        'metrics' => $metrics,
                        'floor' => $otherRoom['floor'] ?? null,
                    ];
                }
            }

            $score = $support !== null ? $support['score'] : $sideScore;
            if ($support === null) {
                $stats['unmatched_sides']++;
            } elseif ($support['gap'] < self::NEARBY_WALL_MIN_DISTANCE) {
                $stats['directly_shared_sides']++;
            } else {
                $stats['eligible_corridor_sides']++;
            }

            $candidate = [
                'wall' => $ownWall,
                'side' => $side,
                'x' => ((float) $ownWall['x1'] + (float) $ownWall['x2']) / 2,
                'y' => ((float) $ownWall['y1'] + (float) $ownWall['y2']) / 2,
                'span' => $ownLength,
                'support_wall_id' => $support !== null ? (int) ($support['wall']['id'] ?? 0) : null,
                'support_room_id' => $support['room_id'] ?? null,
                'support_room_name' => ($support['room'] ?? null) !== null
                    ? (string) ($support['room']['name'] ?? $support['room']['code'] ?? ('Room #' . $support['room_id']))
                    : null,
                'support_floor' => $support['floor'] ?? null,
                'distance' => $support['gap'] ?? null,
                'kind' => 'perimeter_default',
                'score' => $score,
                'shared_boundary_fallback' => $sideHasSharedBoundary,
            ];

            if ($best === null || $candidate['score'] < $best['score']) {
                $best = $candidate;
            }
        }

        if ($best !== null) {
            $stats['selected_side'] = $best['side'];
        }
        $this->lastSearchDiagnostics = $stats;

        return $best;
    }

    private function areOppositeSides(?string $first, ?string $second): bool
    {
        return match ($first) {
            'top' => $second === 'bottom',
            'bottom' => $second === 'top',
            'left' => $second === 'right',
            'right' => $second === 'left',
            default => false,
        };
    }

    private function wallSide(array $wall, array $bounds): ?string
    {
        if (in_array($wall['side'] ?? null, ['top', 'right', 'bottom', 'left'], true)) {
            return (string) $wall['side'];
        }

        if (!isset($wall['x1'], $wall['y1'], $wall['x2'], $wall['y2'])) {
            return null;
        }

        $x1 = (float) $wall['x1'];
        $y1 = (float) $wall['y1'];
        $x2 = (float) $wall['x2'];
        $y2 = (float) $wall['y2'];
        $horizontal = abs($y2 - $y1) <= abs($x2 - $x1);
        $middleX = ($x1 + $x2) / 2;
        $middleY = ($y1 + $y2) / 2;

        if ($horizontal) {
            $topDistance = abs($middleY - $bounds['top']);
            $bottomDistance = abs($middleY - $bounds['bottom']);
            return $topDistance <= $bottomDistance ? 'top' : 'bottom';
        }

        $leftDistance = abs($middleX - $bounds['left']);
        $rightDistance = abs($middleX - $bounds['right']);
        return $leftDistance <= $rightDistance ? 'left' : 'right';
    }

    private function externalWallGap(array $wall, array $bounds, string $side): ?float
    {
        if (!isset($wall['x1'], $wall['y1'], $wall['x2'], $wall['y2'])) {
            return null;
        }

        $x1 = (float) $wall['x1'];
        $y1 = (float) $wall['y1'];
        $x2 = (float) $wall['x2'];
        $y2 = (float) $wall['y2'];
        $horizontal = abs($y2 - $y1) <= abs($x2 - $x1);

        $middleX = ($x1 + $x2) / 2;
        $middleY = ($y1 + $y2) / 2;
        $signedGap = match ($side) {
            'top' => $horizontal ? $bounds['top'] - $middleY : null,
            'bottom' => $horizontal ? $middleY - $bounds['bottom'] : null,
            'left' => !$horizontal ? $bounds['left'] - $middleX : null,
            'right' => !$horizontal ? $middleX - $bounds['right'] : null,
            default => null,
        };

        // Reject a nearby segment that sits materially inside this Room.
        // A small negative drift is accepted as alignment noise.
        if ($signedGap === null || $signedGap < -0.35) {
            return null;
        }

        return max(0.0, $signedGap);
    }

    private function segmentPairMetrics(array $a, array $b): ?array
    {
        foreach (['x1', 'y1', 'x2', 'y2'] as $key) {
            if (!isset($a[$key], $b[$key]) || !is_numeric($a[$key]) || !is_numeric($b[$key])) {
                return null;
            }
        }

        $ax = (float) $a['x2'] - (float) $a['x1'];
        $ay = (float) $a['y2'] - (float) $a['y1'];
        $bx = (float) $b['x2'] - (float) $b['x1'];
        $by = (float) $b['y2'] - (float) $b['y1'];
        $lengthA = hypot($ax, $ay);
        $lengthB = hypot($bx, $by);

        if ($lengthA <= 0.000001 || $lengthB <= 0.000001) {
            return null;
        }

        $parallelCosine = abs((($ax * $bx) + ($ay * $by)) / ($lengthA * $lengthB));
        if ($parallelCosine < cos(deg2rad(self::PARALLEL_ANGLE_TOLERANCE_DEGREES))) {
            return null;
        }

        $unitX = $ax / $lengthA;
        $unitY = $ay / $lengthA;
        $aX = (float) $a['x1'];
        $aY = (float) $a['y1'];
        $b1X = (float) $b['x1'];
        $b1Y = (float) $b['y1'];
        $b2X = (float) $b['x2'];
        $b2Y = (float) $b['y2'];

        $distance1 = abs((($b1X - $aX) * $unitY) - (($b1Y - $aY) * $unitX));
        $distance2 = abs((($b2X - $aX) * $unitY) - (($b2Y - $aY) * $unitX));
        $distance = ($distance1 + $distance2) / 2;

        $projection1 = (($b1X - $aX) * $unitX) + (($b1Y - $aY) * $unitY);
        $projection2 = (($b2X - $aX) * $unitX) + (($b2Y - $aY) * $unitY);
        $overlapStart = max(0.0, min($projection1, $projection2));
        $overlapEnd = min($lengthA, max($projection1, $projection2));
        $overlap = max(0.0, $overlapEnd - $overlapStart);

        if ($overlap <= 0) {
            return null;
        }

        $midProjection = ($overlapStart + $overlapEnd) / 2;
        $midpointX = $aX + ($unitX * $midProjection);
        $midpointY = $aY + ($unitY * $midProjection);

        return [
            'distance' => $distance,
            'overlap' => $overlap,
            'overlap_ratio' => $overlap / min($lengthA, $lengthB),
            'midpoint_x' => $midpointX,
            'midpoint_y' => $midpointY,
        ];
    }

    private function toOpeningCandidate(array $room, array $recommendation): array
    {
        $wall = $recommendation['wall'];
        $horizontal = abs((float) $wall['y2'] - (float) $wall['y1'])
            <= abs((float) $wall['x2'] - (float) $wall['x1']);
        $length = min(4.5, max(1.5, (float) $recommendation['span'] * 0.18));
        $label = (string) ($room['name'] ?? $room['code'] ?? ('Room #' . $room['id']));
        $supportRoomLabel = (string) ($recommendation['support_room_name'] ?? 'Wall tetangga');

        if ($recommendation['kind'] === 'perimeter_default') {
            if (($recommendation['support_room_id'] ?? null) !== null) {
                $reason = sprintf(
                    'Saran pintu awal untuk %s (Room #%d): sisi %s dipilih sebagai arah akses paling masuk akal dari empat Wall Room, dengan acuan Wall #%d milik %s (Room #%d) pada jarak %.2f%%. Posisi awal ditempatkan di tengah Wall Room #%d. Periksa dan hapus manual bila tidak ada pintu pada sisi ini.',
                    $label,
                    (int) $room['id'],
                    $recommendation['side'],
                    (int) ($recommendation['support_wall_id'] ?? 0),
                    $supportRoomLabel,
                    (int) $recommendation['support_room_id'],
                    (float) ($recommendation['distance'] ?? 0.0),
                    (int) $wall['id']
                );
            } else {
                $reason = sprintf(
                    'Saran pintu awal untuk %s (Room #%d): sistem memilih sisi %s dari empat Wall perimeter berdasarkan bentuk dan ketersediaan sisi. Posisi awal ditempatkan di tengah Wall #%d. Ini kandidat awal, bukan deteksi visual; hapus manual bila tidak ada pintu pada sisi ini.',
                    $label,
                    (int) $room['id'],
                    $recommendation['side'],
                    (int) $wall['id']
                );
            }
        } elseif ($recommendation['kind'] === 'floor2_double_wall') {
            $reason = sprintf(
                'Saran posisi untuk %s (Room #%d): Wall milik Room lantai 2 (#%d) berpasangan dengan Wall milik %s (Room #%d, Wall #%d), overlap %.2f%% dan jarak %.2f%%. Ini rekomendasi geometri, bukan deteksi visual pintu.',
                $label,
                (int) $room['id'],
                (int) $wall['id'],
                $supportRoomLabel,
                (int) $recommendation['support_room_id'],
                (int) ($recommendation['support_wall_id'] ?? 0),
                (float) $recommendation['span'],
                (float) $recommendation['distance']
            );
        } elseif (($recommendation['support_room_id'] ?? null) !== null) {
            $reason = sprintf(
                'Saran posisi untuk %s (Room #%d): sisi %s dipilih karena Wall tetangga #%d milik %s (Room #%d) sejajar dan berjarak %.2f%% dari batas Room. Posisi ditambatkan pada Wall Room ini (#%d); ini rekomendasi geometri, bukan deteksi visual pintu.',
                $label,
                (int) $room['id'],
                $recommendation['side'],
                (int) ($recommendation['support_wall_id'] ?? 0),
                $supportRoomLabel,
                (int) $recommendation['support_room_id'],
                (float) $recommendation['distance'],
                (int) $wall['id']
            );
        } else {
            $reason = sprintf(
                'Saran posisi untuk %s (Room #%d): sisi %s dipilih karena Wall umum #%d sejajar dan berjarak %.2f%% dari batas Room. Posisi ditambatkan pada Wall Room ini (#%d); ini rekomendasi geometri, bukan deteksi visual pintu.',
                $label,
                (int) $room['id'],
                $recommendation['side'],
                (int) ($recommendation['support_wall_id'] ?? 0),
                (float) $recommendation['distance'],
                (int) $wall['id']
            );
        }

        return [
            'room_id' => (int) $room['id'],
            'room_label' => $label,
            'floor' => $room['floor'] ?? null,
            'wall_id' => (int) $wall['id'],
            'x' => round((float) $recommendation['x'], 4),
            'y' => round((float) $recommendation['y'], 4),
            'width' => round($horizontal ? $length : 0.55, 4),
            'height' => round($horizontal ? 0.55 : $length, 4),
            'type' => 'door',
            'side' => $recommendation['side'],
            'swing' => 'none',
            'confidence' => null,
            'reason' => $reason,
            'source' => 'room_wall_recommendation',
            'recommendation_kind' => $recommendation['kind'],
            'support_wall_id' => isset($recommendation['support_wall_id']) ? (int) $recommendation['support_wall_id'] : null,
            'support_room_id' => $recommendation['support_room_id'] ?? null,
            'support_floor' => $recommendation['support_floor'] ?? null,
            'visual_evidence_status' => 'geometry_recommendation_not_visual_detection',
            'review_required' => true,
            'review_flags' => $recommendation['kind'] === 'perimeter_default'
                ? ['four_sided_perimeter_initial_suggestion', 'not_a_visual_detection']
                : ['room_wall_geometry_suggestion', 'not_a_visual_detection'],
        ];
    }
}
