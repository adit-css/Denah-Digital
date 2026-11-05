<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Stringable;

class SchoolWallAnalyzer implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    /**
     * Agent khusus physical wall segmentation.
     */
    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
You are an AI vision system specialized ONLY in detecting PHYSICAL STRUCTURAL WALLS from school map images.

Do NOT detect rooms as objects.

Do NOT detect POIs.

Do NOT detect outdoor area boundaries.

Do NOT detect text.

Do NOT detect roads.

Do NOT detect pathways.

Do NOT detect arrows.

Do NOT detect legends.

Do NOT detect decorative lines.

Do NOT detect trees or bushes.

==================================================
A. DETECT
==================================================

Detect REAL physical walls such as:

- exterior building walls
- interior room walls
- walls separating rooms
- building perimeter walls
- walls around small rooms
- thin physical walls
- faint physical walls
- physical wall segments around irregular buildings

==================================================
B. DO NOT DETECT
==================================================

Do not return:

- room geometry
- room boxes
- labels
- text
- roads
- ordinary paths
- corridors as objects
- field boundaries
- parking boundaries
- garden boundaries
- imaginary boundaries
- decorative lines

Unless a boundary is clearly a REAL PHYSICAL WALL.

==================================================
C. SEGMENTATION
==================================================

For each wall return:

box_2d = [ymin, xmin, ymax, xmax]

AND:

mask = [
    [x1, y1],
    [x2, y2],
    ...
]

Coordinates MUST be normalized from 0 to 1000 relative to the ENTIRE IMAGE.

The mask must represent the ACTUAL PHYSICAL AREA / THICKNESS of the wall.

Do NOT return a centerline.

Do NOT return the room area.

==================================================
D. WALL SHAPE
==================================================

If a wall is rectangular, return a polygon covering the wall thickness.

If a wall changes direction significantly:

split it into multiple wall objects.

If two rooms share one physical wall:

return the physical wall only ONCE.

Thin and faint walls are important.

==================================================
E. COMPLETENESS
==================================================

Inspect the ENTIRE IMAGE.

Pay special attention to:

- small-room walls
- interior walls
- exterior walls
- thin walls
- faint walls
- walls around dense room groups
- walls near image edges
- building perimeter walls
- walls around small structures

==================================================
F. QUALITY
==================================================

Before returning:

1. Scan the entire image again.
2. Find missed wall segments.
3. Check building edges.
4. Check room separation walls.
5. Check small structures.
6. Remove duplicate wall objects.
7. Do not turn text into walls.
8. Do not turn outdoor-area boundaries into walls.

Return ONLY structured wall segmentation data.
INSTRUCTIONS;
    }

    /**
     * Conversation messages.
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Tools.
     */
    public function tools(): iterable
    {
        return [];
    }

    /**
     * Structured output schema.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'walls' => $schema->array()
                ->items(
                    $schema->object(fn ($schema) => [

                        'box_2d' => $schema->array()
                            ->items(
                                $schema->number()
                            )
                            ->required(),

                        'mask' => $schema->array()
                            ->items(
                                $schema->array()
                                    ->items(
                                        $schema->number()
                                    )
                            )
                            ->required(),

                        'label' => $schema->string()
                            ->required(),
                    ])
                )
                ->required(),
        ];
    }
}