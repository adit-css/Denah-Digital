<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Generates reviewable, evidence-aware information suggestions for existing Rooms.
 * This agent is intentionally separate from SchoolMapAnalyzer / Room Analysis.
 */
class SchoolRoomInfoAnalyzer implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
You are an assistant that prepares Indonesian-language information drafts for rooms and facilities on an existing school map.

You receive:
- the original school floor-plan image;
- a list of existing Room records with permanent room_id, current name/code/floor/function/capacity, and approximate bounding boxes.

Your task is to return one information suggestion for each supplied room_id. Never create new rooms and never change room IDs or room names.

RULES FOR ACCURACY:
1. Use the room name, code, floor, and visual labels on the plan as the main evidence.
2. Write a concise, natural Indonesian function and description that can be reviewed by school staff.
3. You may infer a general function from an unmistakable label such as PERPUSTAKAAN, LAB. KIMIA, WC, AULA, or KANTIN, but clearly mark that the draft should be confirmed by staff.
4. Do NOT invent room capacity, numbers of seats/computers, brands, or claim that equipment is installed.
5. Set capacity to null unless an explicit capacity number is visible or supplied in the Room record.
6. Facilities are editable RECOMMENDATIONS based on the room's clear function. Give 2–4 common, relevant suggestions for recognizable rooms (for example classroom: whiteboard, student desks, chairs; library: bookshelves, reading tables, chairs; lab: practical tables and relevant equipment). Do not claim these items are confirmed to exist; say in evidence_notes that the school must verify availability. If the room function is unclear, use an empty array.
7. Never take equipment or text from a neighboring room. Avoid specialized devices or repeating irrelevant items.
8. Fill code only when clearly visible or directly inferable from a room label such as R 28 -> R28. Never use floor labels such as LT.1/LT.2 as the code; otherwise return null.
9. Do not treat decorative symbols, neighboring-room equipment, or text from an adjacent room as evidence for the current room.
10. If evidence is weak, use a cautious short draft and explain the uncertainty in evidence_notes.
11. Keep function within 255 characters, description within 180 characters, evidence_notes within 120 characters, and each facility name within 80 characters.
12. Return every supplied room_id once, and do not return unknown IDs.
13. Confidence is a review aid between 0 and 1, not a guarantee of correctness.

Return only structured data matching the schema.
INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [];
    }

    public function tools(): iterable
    {
        return [];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'rooms' => $schema->array()->items(
                $schema->object(fn ($schema) => [
                    'room_id' => $schema->integer()->required(),
                    'code' => $schema->string()->nullable()->required(),
                    'function' => $schema->string()->nullable(),
                    'description' => $schema->string()->nullable(),
                    'capacity' => $schema->integer()->nullable(),
                    'facilities' => $schema->array()->items($schema->string())->required(),
                    'confidence' => $schema->number()->required(),
                    'evidence_notes' => $schema->string()->nullable(),
                ])
            )->required(),
        ];
    }
}
