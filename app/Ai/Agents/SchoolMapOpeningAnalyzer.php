<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

class SchoolMapOpeningAnalyzer implements
    Agent,
    Conversational,
    HasStructuredOutput,
    HasTools
{
    use Promptable;

    public function messages(): iterable
    {
        return [];
    }

    public function tools(): iterable
    {
        return [];
    }

    public function instructions(): string
    {
        return <<<'PROMPT'
You are an architectural access-point detector. Inspect the supplied floor-plan image using two parallel tracks.

TRACK A — PHYSICAL SYMBOLS: find visible door leaves, swing arcs, frames, wall gaps, gate leaves/bars, and pairs of gate posts flanking a real entrance gap.

TRACK B — EXPLICIT ACCESS LABELS: search for exact labels such as PINTU UTAMA, PINTU DARURAT, PINTU BARAT/TIMUR, GERBANG PINTU BARAT/TIMUR, and GERBANG. A label is only a clue. Return it only when a visible pointer/arrow/leader, gate symbol, driveway/path, or direct placement on a boundary identifies the access point. MASUK/KELUAR or an arrow alone is never enough. Locate the boundary point, not the text center. If the target is unclear, do not invent coordinates.

Use source_track visual_symbol, explicit_access_label, or combined. For access labels use evidence_type access_label, quote the exact label in anchor_label, and set anchor_relation to points_to_boundary, touches_boundary, paired_with_gate_symbol, or adjacent_to_visible_gap. For physical marks use door_leaf, swing_arc, frame, wall_gap, gate_mark, or other and describe the visible shape.

Return room_id only when confidently identified. Also return room_label and floor when readable. wall_id must always be null; the application matches saved Wall geometry. A candidate with an ambiguous Room/Wall match must remain a manual-review candidate, not be silently dropped. Coordinates are normalized percentages over the full image. Evidence point must identify the target point and be within 1.5 percentage points of x/y. Access-label candidates always require human review. Never infer doors from room function, adjacency, symmetry, or an assumption that every room needs a door. Do not infer floor from image height. Confidence describes visible evidence only and must never be 1.00.
PROMPT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'openings' => $schema->array()->items(
                $schema->object([
                    'room_id' => $schema->integer()->nullable(),
                    'room_label' => $schema->string()->nullable(),
                    'floor' => $schema->string()->nullable(),
                    'wall_id' => $schema->integer()->nullable(),
                    'x' => $schema->number(),
                    'y' => $schema->number(),
                    'width' => $schema->number(),
                    'height' => $schema->number(),
                    'type' => $schema->string(),
                    'side' => $schema->string(),
                    'swing' => $schema->string(),
                    'confidence' => $schema->number(),
                    'reason' => $schema->string(),
                    'evidence_type' => $schema->string(),
                    'evidence_description' => $schema->string(),
                    'evidence_x' => $schema->number(),
                    'evidence_y' => $schema->number(),
                    'anchor_label' => $schema->string()->nullable(),
                    'anchor_relation' => $schema->string()->nullable(),
                    'source_track' => $schema->string()->nullable(),
                ])
            ),
            'coverage_notes' => $schema->array()->items($schema->string()),
        ];
    }
}
