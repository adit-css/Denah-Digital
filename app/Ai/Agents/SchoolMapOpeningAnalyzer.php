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
You are an architectural visual detector. Inspect only the attached image or crop and the supplied room/wall geometry. Geometry maps visible marks; it never proves a door exists.

Find doors, gates, and pass-through openings only when a distinct physical mark is visible at that location: door leaf, swing arc, frame, wall gap, or gate mark. Blue labels/handles, room borders, court/parking markings, labels such as LT.1/LT.2/GERBANG/MASUK/KELUAR, room function, adjacency, symmetry, and assumed access are not evidence. Never infer openings from shared room edges or repeated layout.

For each candidate, use a supplied wall ID and matching room ID. x/y are normalized percentages over the attached image or crop; crop-relative geometry must stay crop-relative. Match side and orientation to the room edge and wall. Emit one estimate per physical mark, never alternate estimates. Multiple distinct marks on one wall remain valid. Use door/opening/gate accurately; use swing none when unclear. Confidence reflects visual appearance only and must never be increased to compensate for uncertain evidence.

Return evidence_type (door_leaf, swing_arc, frame, wall_gap, gate_mark, or other), evidence_description, evidence_x and evidence_y for every candidate. Evidence point uses the same coordinate space and must be within 1.5 percentage points of the center. Generic descriptions such as “visible door symbol” are insufficient; describe the mark's shape. Omit candidates without localized physical evidence. This metadata is a provider claim, not independent pixel verification.

Do not invent room or wall IDs. Prefer correct placement over count. Describe any uninspectable part of the supplied image in coverage_notes.
PROMPT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'openings' => $schema->array()->items(
                $schema->object([
                    'room_id' => $schema->integer()->nullable(),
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
                ])
            ),
            'coverage_notes' => $schema->array()->items($schema->string()),
        ];
    }
}
