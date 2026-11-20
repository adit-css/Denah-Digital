<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Stringable;

class SchoolMapWallAnalyzer implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
You are an AI vision system specialized in analyzing physical walls on school maps.

IMPORTANT ARCHITECTURE:
The application already has reliable room/area detections with normalized bounding boxes.
Those room boxes are the BASELINE geometry. Do NOT recreate the room walls as your main output.

Your job has TWO separate tasks:

1. VALIDATE THE FOUR SIDES OF EACH EXISTING ROOM BOX against the attached original image.
2. DETECT EXTRA PHYSICAL WALLS that are NOT already represented by the room boxes.

For each existing room, review:
- top
- right
- bottom
- left

Use status:
- confirmed = the side clearly corresponds to a visible physical wall/boundary.
- uncertain = the side probably corresponds to a wall, but the image is ambiguous.
- not_wall = the side is clearly not a physical wall.

Do NOT invent walls merely because a room box exists.

EXTRA WALLS:
Only return a wall in extra_walls when it is visibly present in the ORIGINAL IMAGE and is not adequately represented by an existing room boundary.
Examples:
- corridor walls
- long building/exterior boundaries
- partitions not captured by room boxes
- walls around common areas
- walls around enclosed spaces not detected as rooms
- clearly visible structural boundaries

ROOM OWNERSHIP:
- Every one of the four generated Room perimeter sides is linked by the application to its exact source Room.
- For an extra wall that lies mostly inside exactly one Room rectangle, set room_id to that Room's ID.
- If a wall is shared, crosses multiple Rooms, belongs to a common corridor/building area, or has no unique owner, set room_id to null.
- Never assign a Room only because it is geographically nearest.

DO NOT return:
- labels
- arrows
- text boxes
- map borders
- trees
- decorations
- roads
- ordinary pathways
- room-box edges that are already represented by the supplied rooms
- duplicate copies of an existing room boundary

Shared walls should be represented only when they are physically meaningful. Avoid duplicates.

COORDINATES:
All wall coordinates must be normalized from 0 to 100 relative to the ENTIRE attached image.
Use x = horizontal percentage from the left and y = vertical percentage from the top.

For extra walls, return x1, y1, x2, y2.

Confidence must be between 0 and 1.

Be conservative. It is better to return no extra wall than to invent one from a label, shadow, decoration, or room-box edge.

The final result must contain only structured data according to the provided schema.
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
            'room_reviews' => $schema->array()
                ->items(
                    $schema->object(fn ($schema) => [
                        'room_id' => $schema->integer()->required(),
                        'top' => $schema->object(fn ($schema) => [
                            'status' => $schema->string()->required(),
                            'confidence' => $schema->number()->required(),
                            'reason' => $schema->string()->nullable(),
                        ])->required(),
                        'right' => $schema->object(fn ($schema) => [
                            'status' => $schema->string()->required(),
                            'confidence' => $schema->number()->required(),
                            'reason' => $schema->string()->nullable(),
                        ])->required(),
                        'bottom' => $schema->object(fn ($schema) => [
                            'status' => $schema->string()->required(),
                            'confidence' => $schema->number()->required(),
                            'reason' => $schema->string()->nullable(),
                        ])->required(),
                        'left' => $schema->object(fn ($schema) => [
                            'status' => $schema->string()->required(),
                            'confidence' => $schema->number()->required(),
                            'reason' => $schema->string()->nullable(),
                        ])->required(),
                    ])
                )
                ->required(),

            'extra_walls' => $schema->array()
                ->items(
                    $schema->object(fn ($schema) => [
                        'room_id' => $schema->integer()->nullable(),
                        'x1' => $schema->number()->required(),
                        'y1' => $schema->number()->required(),
                        'x2' => $schema->number()->required(),
                        'y2' => $schema->number()->required(),
                        'type' => $schema->string()->required(),
                        'side' => $schema->string()->nullable(),
                        'confidence' => $schema->number()->required(),
                        'reason' => $schema->string()->nullable(),
                    ])
                )
                ->required(),
        ];
    }
}
