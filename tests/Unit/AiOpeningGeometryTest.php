<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\AiOpeningController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AiOpeningGeometryTest extends TestCase
{
    public function test_wall_projection_accepts_exact_and_small_offset_candidates(): void
    {
        $exact = $this->invoke('projectOpeningCenterToWall', 50.0, 10.0, 0.0, 10.0, 100.0, 10.0);
        $offset = $this->invoke('projectOpeningCenterToWall', 50.0, 10.5, 0.0, 10.0, 100.0, 10.0);

        $this->assertSame('valid', $exact['status']);
        $this->assertSame(0.0, $exact['distance']);
        $this->assertSame('valid', $offset['status']);
        $this->assertSame(10.0, $offset['y']);
        $this->assertSame(0.5, $offset['distance']);
    }

    public function test_wall_projection_rejects_distant_and_out_of_segment_candidates(): void
    {
        $far = $this->invoke('projectOpeningCenterToWall', 50.0, 12.0, 0.0, 10.0, 100.0, 10.0);
        $pastEndpoint = $this->invoke('projectOpeningCenterToWall', -2.0, 10.0, 0.0, 10.0, 100.0, 10.0);

        $this->assertSame('candidate_too_far_from_wall', $far['status']);
        $this->assertSame('projection_outside_wall', $pastEndpoint['status']);
    }

    public function test_wall_projection_supports_vertical_segments(): void
    {
        $result = $this->invoke('projectOpeningCenterToWall', 40.0, 50.4, 40.0, 10.0, 40.0, 90.0);

        $this->assertSame('valid', $result['status']);
        $this->assertSame(40.0, $result['x']);
        $this->assertSame(50.4, $result['y']);
    }

    public function test_missing_ids_are_recovered_only_from_unique_geometry_matches(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90]];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [['x' => 30, 'y' => 90]], $rooms, $walls);

        $this->assertSame(7, $result['candidates'][0]['room_id']);
        $this->assertSame(12, $result['candidates'][0]['wall_id']);
        $this->assertSame(1, $result['diagnostics']['room_ids_recovered']);
        $this->assertSame(1, $result['diagnostics']['wall_ids_recovered']);
        $this->assertSame(0, $result['diagnostics']['room_id_missing_after_normalization']);
        $this->assertSame(0, $result['diagnostics']['wall_id_missing_after_normalization']);
    }

    public function test_unique_same_room_wall_can_be_recovered_when_reported_wall_is_wrong(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [
            ['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 20, 'x2' => 90, 'y2' => 20],
            ['id' => 13, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
        ];

        $recovered = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 90.0, 7, $rooms, $walls, 12);

        $this->assertNotNull($recovered);
        $this->assertSame(13, $recovered['id']);
    }

    public function test_unique_unowned_building_wall_can_be_recovered_only_when_it_lies_on_the_room_edge(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [
            ['id' => 20, 'room_id' => null, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
            ['id' => 21, 'room_id' => null, 'x1' => 10, 'y1' => 70, 'x2' => 90, 'y2' => 70],
        ];

        $recovered = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 90.0, 7, $rooms, $walls, 999);
        $this->assertNotNull($recovered);
        $this->assertSame(20, $recovered['id']);

        $notOnRoomEdge = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 70.0, 7, $rooms, $walls, 999);
        $this->assertNull($notOnRoomEdge);

        // Even when a wall lies on the Room edge, do not stretch a short segment
        // to accept a candidate that sits 4% beyond its endpoint.
        $shortEdgeWall = [[
            'id' => 22,
            'room_id' => null,
            'x1' => 10,
            'y1' => 90,
            'x2' => 26,
            'y2' => 90,
        ]];
        $outsideSegment = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 90.0, 7, $rooms, $shortEdgeWall, 999);
        $this->assertNull($outsideSegment);
    }

    public function test_unowned_wall_recovery_does_not_use_a_wall_owned_by_another_room(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [['id' => 20, 'room_id' => 8, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90]];

        $recovered = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 90.0, 7, $rooms, $walls, 999);
        $this->assertNull($recovered);
    }

    public function test_ambiguous_same_room_wall_recovery_remains_unresolved(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [
            ['id' => 13, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
            ['id' => 14, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
        ];

        $recovered = $this->invoke('findUniqueOpeningWallForRoom', 30.0, 90.0, 7, $rooms, $walls, 12);

        $this->assertNull($recovered);
    }

    public function test_wall_room_relationship_resolves_overlapping_floor_room_geometry_without_using_image_y(): void
    {
        $rooms = [
            ['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80, 'floor' => 'LT.1'],
            ['id' => 8, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80, 'floor' => 'LT.2'],
        ];
        $walls = [['id' => 12, 'room_id' => 8, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90]];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [['wall_id' => 12, 'x' => 30, 'y' => 90]], $rooms, $walls);

        $this->assertSame(8, $result['candidates'][0]['room_id']);
        $this->assertSame(0, $result['diagnostics']['room_id_missing_after_normalization']);
    }

    public function test_ambiguous_or_absent_geometry_matches_remain_unresolved(): void
    {
        $rooms = [
            ['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80],
            ['id' => 8, 'x' => 20, 'y' => 20, 'w' => 60, 'h' => 60],
        ];
        $walls = [
            ['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
            ['id' => 13, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
        ];
        $ambiguous = $this->invoke('normalizeOpeningCandidateIdentifiers', [['x' => 30, 'y' => 50]], $rooms, $walls);
        $absent = $this->invoke('normalizeOpeningCandidateIdentifiers', [['x' => 2, 'y' => 2]], [], []);

        $this->assertSame(['ambiguous_room_geometry_match'], $ambiguous['candidates'][0]['_normalization_errors']);
        $this->assertSame(['no_room_geometry_match'], $absent['candidates'][0]['_normalization_errors']);
        $this->assertSame(1, $ambiguous['diagnostics']['room_id_missing_after_normalization']);
        $this->assertSame(1, $absent['diagnostics']['normalization_failed_candidates']);

        $wallAmbiguous = $this->invoke('normalizeOpeningCandidateIdentifiers', [['room_id' => 7, 'x' => 30, 'y' => 90]], [$rooms[0]], $walls);
        $this->assertSame(['no_wall_geometry_match'], $wallAmbiguous['candidates'][0]['_normalization_errors']);
        $this->assertSame(1, $wallAmbiguous['diagnostics']['normalized_candidates']);
        $this->assertSame(1, $wallAmbiguous['diagnostics']['candidates_retained_for_manual_review']);
    }

    public function test_provider_wall_id_is_ignored_and_candidate_is_not_attached_to_a_distant_wall(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 98.5, 'x2' => 90, 'y2' => 98.5]];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [[
            'room_id' => 7, 'wall_id' => 12, 'x' => 30, 'y' => 89.8,
        ]], $rooms, $walls);

        $this->assertNull($result['candidates'][0]['wall_id']);
        $this->assertSame(['no_wall_geometry_match'], $result['candidates'][0]['_normalization_errors']);
        $this->assertSame(1, $result['diagnostics']['provider_wall_ids_ignored']);
        $this->assertSame('candidate_too_far_from_wall', $this->invoke('projectOpeningCenterToWall', 30.0, 89.8, 10.0, 98.5, 90.0, 98.5)['status']);
    }

    public function test_candidate_with_room_id_recovers_unique_wall_from_saved_geometry(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [
            ['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 10, 'x2' => 90, 'y2' => 10],
            ['id' => 13, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
        ];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [[
            'room_id' => 7, 'wall_id' => 99999, 'x' => 30, 'y' => 90,
        ]], $rooms, $walls);

        $this->assertSame(7, $result['candidates'][0]['room_id']);
        $this->assertSame(13, $result['candidates'][0]['wall_id']);
        $this->assertSame(1, $result['diagnostics']['wall_ids_recovered']);
        $this->assertSame([], $result['candidates'][0]['_normalization_errors']);
    }

    public function test_candidate_without_ids_recovers_a_unique_room_and_wall_pair(): void
    {
        $rooms = [['id' => 7, 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $walls = [['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90]];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [['x' => 30, 'y' => 90]], $rooms, $walls);

        $this->assertSame(7, $result['candidates'][0]['room_id']);
        $this->assertSame(12, $result['candidates'][0]['wall_id']);
        $this->assertSame([], $result['candidates'][0]['_normalization_errors']);
        $this->assertSame(1, $result['diagnostics']['room_ids_recovered']);
        $this->assertSame(1, $result['diagnostics']['wall_ids_recovered']);
    }

    public function test_room_label_and_floor_recover_room_id_without_provider_room_id(): void
    {
        $rooms = [
            ['id' => 7, 'name' => 'R. BK', 'code' => 'BK', 'floor' => 'LT.1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 20],
            ['id' => 8, 'name' => 'R. BK', 'code' => 'BK2', 'floor' => 'LT.2', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 20],
        ];
        $walls = [['id' => 12, 'room_id' => 7, 'x1' => 10, 'y1' => 30, 'x2' => 30, 'y2' => 30]];
        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [[
            'room_label' => 'R BK', 'floor' => 'Lantai 1', 'x' => 20, 'y' => 30,
        ]], $rooms, $walls);

        $this->assertSame(7, $result['candidates'][0]['room_id']);
        $this->assertSame(12, $result['candidates'][0]['wall_id']);
        $this->assertSame(1, $result['diagnostics']['room_ids_recovered_by_label']);
    }


    public function test_room_label_alias_and_floor_prevent_cross_floor_room_linking(): void
    {
        $rooms = [
            ['id' => 7, 'name' => 'BK', 'code' => 'BK2', 'floor' => 'LT.2', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 20],
            ['id' => 8, 'name' => 'BK', 'code' => 'BK1', 'floor' => 'LT.1', 'x' => 10, 'y' => 10, 'w' => 20, 'h' => 20],
        ];
        $walls = [
            ['id' => 12, 'room_id' => 8, 'x1' => 10, 'y1' => 30, 'x2' => 30, 'y2' => 30],
        ];

        $result = $this->invoke('normalizeOpeningCandidateIdentifiers', [[
            'room_id' => 7,
            'room_label' => 'R. BK',
            'floor' => 'Lantai 1',
            'x' => 20,
            'y' => 30,
        ]], $rooms, $walls);

        $this->assertSame(8, $result['candidates'][0]['room_id']);
        $this->assertSame(12, $result['candidates'][0]['wall_id']);
        $this->assertContains('room_floor_mismatch', $result['candidates'][0]['_normalization_errors']);
        $this->assertSame(1, $result['diagnostics']['room_ids_recovered_by_label']);
    }

    public function test_manual_review_candidate_can_keep_a_unique_wall_when_room_is_unknown(): void
    {
        $candidate = [
            'x' => 75.0, 'y' => 92.0, 'width' => 5.0, 'height' => 1.0,
            'type' => 'gate', 'side' => 'bottom', 'swing' => 'none', 'confidence' => 0.9,
            'reason' => 'Two black gate posts flank a visible gap at the site boundary.',
            'evidence_type' => 'gate_mark',
            'evidence_description' => 'Two black posts stand on either side of a visible entrance gap.',
            'evidence_x' => 75.0, 'evidence_y' => 92.0,
            'source_track' => 'visual_symbol',
        ];

        $manual = $this->invoke('buildManualReviewOpeningCandidate', $candidate, null, 15, null, ['no_room_geometry_match'], 'batch-test');

        $this->assertNotNull($manual);
        $this->assertNull($manual['room_id']);
        $this->assertSame(15, $manual['wall_id']);
        $this->assertContains('room_unresolved_manual_review', $manual['review_flags']);
        $this->assertNotContains('wall_unresolved_manual_review', $manual['review_flags']);
    }

    public function test_explicit_access_label_requires_a_known_label_and_boundary_relation(): void
    {
        $valid = $this->invoke('openingVisualEvidenceStatus', [
            'x' => 75.0, 'y' => 92.0, 'type' => 'gate', 'reason' => 'GERBANG PINTU TIMUR points to the site boundary',
            'evidence_type' => 'access_label',
            'evidence_description' => 'The visible GERBANG PINTU TIMUR label and marker point to the lower site boundary.',
            'evidence_x' => 75.0, 'evidence_y' => 92.0,
            'anchor_label' => 'GERBANG PINTU TIMUR', 'anchor_relation' => 'points_to_boundary',
        ]);
        $labelOnly = $this->invoke('openingVisualEvidenceStatus', [
            'x' => 75.0, 'y' => 92.0, 'type' => 'gate', 'reason' => 'MASUK arrow appears nearby',
            'evidence_type' => 'access_label',
            'evidence_description' => 'MASUK text is visible near the lower area.',
            'evidence_x' => 75.0, 'evidence_y' => 92.0,
            'anchor_label' => 'MASUK', 'anchor_relation' => 'points_to_boundary',
        ]);

        $this->assertSame('provider_reported_access_label', $valid);
        $this->assertSame('missing_or_generic', $labelOnly);
    }

    public function test_unresolved_access_label_is_kept_for_manual_review_not_auto_linked(): void
    {
        $candidate = [
            'x' => 75.0, 'y' => 92.0, 'width' => 5.0, 'height' => 1.0,
            'type' => 'gate', 'side' => 'bottom', 'swing' => 'none', 'confidence' => 0.85,
            'reason' => 'GERBANG PINTU TIMUR label and directional marker identify the site boundary.',
            'evidence_type' => 'access_label',
            'evidence_description' => 'The GERBANG PINTU TIMUR label and marker point to the lower site boundary.',
            'evidence_x' => 75.0, 'evidence_y' => 92.0,
            'anchor_label' => 'GERBANG PINTU TIMUR', 'anchor_relation' => 'points_to_boundary',
            'source_track' => 'explicit_access_label',
        ];

        $manual = $this->invoke('buildManualReviewOpeningCandidate', $candidate, null, null, null, ['no_room_geometry_match', 'no_wall_geometry_match'], 'batch-test');

        $this->assertNotNull($manual);
        $this->assertNull($manual['room_id']);
        $this->assertNull($manual['wall_id']);
        $this->assertTrue($manual['review_required']);
        $this->assertContains('room_unresolved_manual_review', $manual['review_flags']);
        $this->assertContains('wall_unresolved_manual_review', $manual['review_flags']);
        $this->assertSame('provider_reported_access_label', $manual['visual_evidence_status']);
    }

    public function test_masuk_label_or_arrow_alone_is_not_retained_as_a_candidate(): void
    {
        $candidate = [
            'x' => 75.0, 'y' => 92.0, 'width' => 5.0, 'height' => 1.0,
            'type' => 'gate', 'side' => 'bottom', 'confidence' => 0.9,
            'reason' => 'An arrow and MASUK label are visible.',
            'evidence_type' => 'access_label', 'evidence_description' => 'MASUK label with arrow.',
            'evidence_x' => 75.0, 'evidence_y' => 92.0,
            'anchor_label' => 'MASUK', 'anchor_relation' => 'points_to_boundary',
        ];

        $manual = $this->invoke('buildManualReviewOpeningCandidate', $candidate, null, null, null, [], 'batch-test');
        $this->assertNull($manual);
    }

    public function test_gate_evidence_alias_is_canonicalized_without_weakening_shape_checks(): void
    {
        $status = $this->invoke('openingVisualEvidenceStatus', [
            'x' => 75.39,
            'y' => 91.82,
            'type' => 'gate',
            'reason' => 'Visible black gate posts flank a clear gap in the boundary wall',
            'evidence_type' => 'gate',
            'evidence_description' => 'Two black gate posts stand on either side of the entrance gap',
            'evidence_x' => 75.39,
            'evidence_y' => 91.57,
        ]);

        $this->assertSame('provider_reported_localized', $status);
    }

    public function test_six_overlapping_source_crops_keep_room_floor_and_id_free_wall_geometry(): void
    {
        $image = imagecreatetruecolor(640, 360);
        ob_start();
        imagepng($image);
        $contents = ob_get_clean();
        imagedestroy($image);

        $walls = [
            ['id' => 1, 'room_id' => 7, 'x1' => 10, 'y1' => 50, 'x2' => 90, 'y2' => 50],
            ['id' => 2, 'room_id' => 7, 'x1' => 50, 'y1' => 10, 'x2' => 50, 'y2' => 90],
        ];
        $rooms = [['id' => 7, 'name' => 'Room', 'code' => '', 'floor' => 'LT.1', 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80]];
        $plan = $this->invoke('buildOpeningAnalysisAreas', $contents, 'image/png', $walls, $rooms);

        $this->assertSame(6, $plan['planned_count']);
        $this->assertCount(6, $plan['areas']);
        $this->assertSame([], $plan['failed']);
        $this->assertCount(6, array_unique(array_column($plan['areas'], 'crop_id')));
        $allWallRows = array_merge(...array_column($plan['areas'], 'wall_records'));
        $this->assertGreaterThanOrEqual(2, count(array_filter($allWallRows, static fn (string $row): bool => str_starts_with($row, '7|'))));
        $allRoomRows = array_merge(...array_column($plan['areas'], 'room_records'));
        $this->assertNotEmpty(array_filter($allRoomRows, static fn (string $row): bool => str_starts_with($row, '7|LT.1|Room|')));
    }

    public function test_crop_local_candidate_and_evidence_coordinates_map_back_to_full_image(): void
    {
        $area = [
            'left_pct' => 31.5,
            'top_pct' => 45.5,
            'width_pct' => 38.5,
            'height_pct' => 54.5,
        ];
        $mapped = $this->invoke('mapOpeningFromCrop', [
            'x' => 25,
            'y' => 70,
            'width' => 4,
            'height' => 2,
            'evidence_x' => 25,
            'evidence_y' => 70,
        ], $area);

        $this->assertEqualsWithDelta(41.125, $mapped['x'], 0.0001);
        $this->assertEqualsWithDelta(83.65, $mapped['y'], 0.0001);
        $this->assertEqualsWithDelta(1.54, $mapped['width'], 0.0001);
        $this->assertEqualsWithDelta(1.09, $mapped['height'], 0.0001);
        $this->assertSame($mapped['x'], $mapped['evidence_x']);
        $this->assertSame($mapped['y'], $mapped['evidence_y']);

        $edge = $this->invoke('mapOpeningFromCrop', ['x' => 100, 'y' => 100], $area);
        $this->assertEqualsWithDelta(70.0, $edge['x'], 0.0001);
        $this->assertEqualsWithDelta(100.0, $edge['y'], 0.0001);
    }

    public function test_invalid_crop_decode_falls_back_to_original_fixture_without_claiming_crop_coverage(): void
    {
        $plan = $this->invoke('buildOpeningAnalysisAreas', 'invalid-image-fixture', 'image/gif', [
            ['id' => 1, 'room_id' => 7, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90],
        ], [
            ['id' => 7, 'name' => 'Room', 'code' => '', 'x' => 10, 'y' => 10, 'w' => 80, 'h' => 80],
        ]);

        $this->assertSame(1, $plan['planned_count']);
        $this->assertCount(1, $plan['areas']);
        $this->assertSame('full-image-uncropped', $plan['areas'][0]['crop_id']);
        $this->assertNotEmpty($plan['notes']);
        $this->assertSame(100.0, $plan['areas'][0]['width_pct']);
    }

    public function test_provider_evidence_must_be_specific_and_localized_to_candidate(): void
    {
        $base = ['x' => 25.0, 'y' => 40.0, 'type' => 'door', 'reason' => 'Short curved door leaf stroke at the gap', 'evidence_type' => 'door_leaf'];
        $generic = $this->invoke('openingVisualEvidenceStatus', $base + [
            'evidence_description' => 'Visible door leaf symbol and swing arc',
            'evidence_x' => 25,
            'evidence_y' => 40,
        ]);
        $localized = $this->invoke('openingVisualEvidenceStatus', $base + [
            'evidence_description' => 'Short curved leaf stroke meets the wall gap at the hinge',
            'evidence_x' => 25.2,
            'evidence_y' => 40.1,
        ]);
        $mislocalized = $this->invoke('openingVisualEvidenceStatus', $base + [
            'evidence_description' => 'Short curved leaf stroke meets the wall gap at the hinge',
            'evidence_x' => 30,
            'evidence_y' => 40,
        ]);

        $this->assertSame('missing_or_generic', $generic);
        $this->assertSame('provider_reported_localized', $localized);
        $this->assertSame('evidence_point_not_localized', $mislocalized);
    }

    public function test_same_wall_candidates_at_distinct_positions_are_not_deduplicated(): void
    {
        $segments = [1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0]];

        $reason = $this->invoke(
            'duplicateOpeningReason',
            $this->candidate(1, 40.0, 10.0),
            $this->candidate(1, 45.0, 10.0),
            $segments
        );

        $this->assertNull($reason);
    }

    public function test_same_opening_on_adjacent_wall_segments_is_deduplicated(): void
    {
        $segments = [
            1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 50.0, 'y2' => 10.0],
            2 => ['x1' => 50.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0],
        ];

        $reason = $this->invoke(
            'duplicateOpeningReason',
            $this->candidate(1, 50.02, 10.0),
            $this->candidate(2, 49.98, 10.0),
            $segments
        );

        $this->assertSame('duplicate_cross_wall', $reason);
    }

    public function test_nearby_distinct_openings_are_not_deduplicated(): void
    {
        $segments = [1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0]];

        $reason = $this->invoke(
            'duplicateOpeningReason',
            $this->candidate(1, 50.0, 10.0),
            $this->candidate(1, 50.5, 10.0),
            $segments
        );

        $this->assertNull($reason);
    }

    public function test_different_room_ids_on_the_same_stored_floor_can_still_be_deduplicated(): void
    {
        $segments = [
            1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 50.0, 'y2' => 10.0],
            2 => ['x1' => 50.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0],
        ];
        $first = $this->candidate(1, 50.0, 10.0);
        $second = $this->candidate(2, 50.02, 10.0);
        $first['room_id'] = 10;
        $second['room_id'] = 11;
        $first['floor'] = 'LT.1';
        $second['floor'] = 'Lantai 1';

        $this->assertSame('duplicate_cross_wall', $this->invoke('duplicateOpeningReason', $first, $second, $segments));
    }

    public function test_same_coordinates_on_different_stored_floors_are_never_duplicates(): void
    {
        $segments = [
            1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 50.0, 'y2' => 10.0],
            2 => ['x1' => 50.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0],
        ];
        $first = $this->candidate(1, 50.0, 10.0);
        $second = $this->candidate(2, 50.05, 10.0);
        $first['room_id'] = 10;
        $second['room_id'] = 11;
        $first['floor'] = 'LT.1';
        $second['floor'] = 'LT.2';

        $this->assertNull($this->invoke('duplicateOpeningReason', $first, $second, $segments));

        $second['x'] = 50.0;
        $this->assertNull($this->invoke('duplicateOpeningReason', $first, $second, $segments));
    }

    public function test_unknown_room_floor_is_flagged_instead_of_inferred(): void
    {
        $candidate = $this->candidate(1, 50.0, 10.0);
        $candidate['floor'] = null;
        $flags = $this->invoke('openingReviewFlags', $candidate, [$candidate], [
            1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0],
        ]);

        $this->assertContains('room_floor_unknown_review_required', $flags);
        $this->assertNull($candidate['floor']);
    }

    public function test_overlapping_predictions_for_one_physical_symbol_are_identified_as_duplicates(): void
    {
        $segments = [1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0]];

        $reason = $this->invoke(
            'duplicateOpeningReason',
            $this->candidate(1, 50.0, 10.0),
            $this->candidate(1, 50.05, 10.0),
            $segments
        );

        $this->assertSame('duplicate_same_wall', $reason);
    }

    public function test_same_symbol_seen_in_overlapping_crops_deduplicates_but_separate_same_wall_openings_remain(): void
    {
        $segments = [1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0]];
        $firstCrop = $this->candidate(1, 50.0, 10.0);
        $sameSymbol = $this->candidate(1, 50.4, 10.0);
        $firstCrop['_source_crop_id'] = 'r1-c2';
        $sameSymbol['_source_crop_id'] = 'r1-c3';
        $distinct = $this->candidate(1, 52.0, 10.0);
        $distinct['_source_crop_id'] = 'r1-c3';

        $this->assertSame('duplicate_same_wall', $this->invoke('duplicateOpeningReason', $firstCrop, $sameSymbol, $segments));
        $this->assertNull($this->invoke('duplicateOpeningReason', $sameSymbol, $distinct, $segments));
    }

    public function test_unverified_nearby_predictions_and_conflicting_direction_claims_are_flagged(): void
    {
        $segments = [1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0]];
        $westGate = $this->candidate(1, 67.0, 10.0);
        $westGate['reason'] = 'Visible GERBANG PINTU BARAT symbol';
        $nearbyEstimate = $this->candidate(1, 68.0, 10.0);
        $candidates = [$westGate, $nearbyEstimate];

        $flags = $this->invoke('openingReviewFlags', $westGate, $candidates, $segments);

        $this->assertContains('visual_evidence_missing_or_generic', $flags);
        $this->assertContains('reason_direction_conflicts_with_horizontal_position', $flags);
        $this->assertContains('nearby_same_wall_predictions_need_separate_visual_confirmation', $flags);
    }

    public function test_duplicate_tie_breaking_is_deterministic(): void
    {
        $segments = [
            1 => ['x1' => 0.0, 'y1' => 10.0, 'x2' => 50.0, 'y2' => 10.0],
            2 => ['x1' => 50.0, 'y1' => 10.0, 'x2' => 100.0, 'y2' => 10.0],
        ];
        $higherId = $this->candidate(2, 50.0, 10.0);
        $lowerId = $this->candidate(1, 50.0, 10.0);

        $this->assertSame(
            'duplicate_cross_wall',
            $this->invoke('duplicateOpeningReason', $higherId, $lowerId, $segments)
        );
        $this->assertTrue($this->invoke('shouldPreferOpeningCandidate', $lowerId, $higherId));
        $this->assertFalse($this->invoke('shouldPreferOpeningCandidate', $higherId, $lowerId));
    }

    private function candidate(int $wallId, float $x, float $y): array
    {
        return [
            'wall_id' => $wallId,
            'room_id' => 10,
            'x' => $x,
            'y' => $y,
            'width' => 2.0,
            'height' => 0.5,
            'type' => 'door',
            'side' => 'top',
            'confidence' => 0.9,
        ];
    }

    private function invoke(string $method, mixed ...$arguments): mixed
    {
        $reflection = new ReflectionMethod(AiOpeningController::class, $method);
        $reflection->setAccessible(true);

        return $reflection->invoke(new AiOpeningController(), ...$arguments);
    }
}
