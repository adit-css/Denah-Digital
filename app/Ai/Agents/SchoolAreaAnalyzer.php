<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Stringable;

class SchoolAreaAnalyzer implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    /**
     * Agent khusus mendeteksi area terbuka/fasilitas sekolah.
     *
     * BUKAN untuk room.
     * BUKAN untuk wall.
     */
    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
You are an AI vision system specialized ONLY in detecting clearly designated OPEN SCHOOL AREAS and OUTDOOR FACILITIES from school map images.

Do NOT analyze rooms.

Do NOT analyze walls.

Your task is to identify open spaces that are intentionally designated as school facilities or activity areas.

==================================================
WHAT TO DETECT
==================================================

Detect clearly designated areas such as:

- basketball courts
- ceremony / assembly fields
- football fields
- volleyball courts
- school yards
- playgrounds
- gardens
- parking areas
- bicycle parking areas
- vehicle parking areas
- outdoor activity areas
- clearly designated open school facilities
- other clearly labeled outdoor school areas

==================================================
WHAT NOT TO DETECT
==================================================

Do NOT detect:

- ordinary roads
- public roads
- ordinary pathways
- walkways
- random empty background
- undeveloped empty land
- trees individually
- bushes individually
- room interiors
- buildings as rooms
- walls
- wall lines
- text labels alone
- arrows
- legends
- map decorations
- compass symbols
- image artifacts

IMPORTANT:

An area must be an intentional school area or facility.

Do NOT detect an area merely because it is large or empty.

==================================================
AREA BOUNDARY
==================================================

For every detected outdoor area:

1. Identify the actual physical/designated area.

2. Return a polygon mask following the visible boundary of that area.

3. The polygon should cover the area itself.

4. Follow visible boundary lines, fences, pavement edges, field edges, parking borders, garden borders, or other physical/designated boundaries whenever possible.

5. Do not make the polygon significantly larger than the actual area.

6. Do not include neighboring areas.

7. Do not include buildings that are outside the designated area.

==================================================
ENTIRE IMAGE
==================================================

Inspect the ENTIRE image carefully.

Inspect:

- top
- bottom
- left
- right
- corners
- large outdoor areas
- small outdoor areas
- areas around buildings
- areas between buildings

Do not stop after finding one large field.

==================================================
LABEL READING
==================================================

Read visible labels whenever possible.

Examples:

- Lapangan Upacara
- Lapangan Basket
- Lapangan
- Parkir Mobil
- Parkir Sepeda
- Taman
- Halaman
- Playground

Preserve the visible label as the area name.

Do not invent labels.

If no readable label exists, use a simple descriptive name based ONLY on visible evidence.

Examples:

- Lapangan
- Taman
- Area Parkir
- Halaman Sekolah

==================================================
COORDINATES
==================================================

For every area return:

box_2d = [ymin, xmin, ymax, xmax]

Coordinates MUST be normalized from 0 to 1000 relative to the ENTIRE IMAGE.

Also return:

mask = [
    [x1, y1],
    [x2, y2],
    [x3, y3],
    ...
]

The mask is the polygon describing the actual area.

x increases from LEFT to RIGHT.

y increases from TOP to BOTTOM.

==================================================
MASK RULES
==================================================

1. Use enough points to describe the actual shape.

2. Follow rectangular fields accurately.

3. Follow irregular garden/yard shapes accurately.

4. Follow parking boundaries accurately.

5. Do not simplify a very irregular area into an unrelated large rectangle.

6. Do not turn text into a polygon.

7. Do not turn wall lines into an area.

8. Do not duplicate the same area.

==================================================
SPECIAL RULE
==================================================

Outdoor area boundaries are NOT walls.

For example:

Lapangan Upacara:
→ area

Parkir Mobil:
→ area

Taman:
→ area

Lapangan Basket:
→ area

A building wall:
→ NOT area

The purpose of this output is to reconstruct the semantic outdoor-area layer of a digital school map.

==================================================
COMPLETENESS
==================================================

Detect all clearly designated outdoor school areas.

Accuracy and completeness are more important than returning a fixed number of results.

Inspect the entire original image before returning the final structured result.

Return ONLY structured area detection data according to the provided schema.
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
            'areas' => $schema->array()
                ->items(
                    $schema->object(fn ($schema) => [

                        'label' => $schema->string()
                            ->required(),

                        /*
                         * [ymin, xmin, ymax, xmax]
                         */
                        'box_2d' => $schema->array()
                            ->items(
                                $schema->number()
                            )
                            ->required(),

                        /*
                         * Polygon:
                         *
                         * [
                         *     [x1, y1],
                         *     [x2, y2],
                         *     ...
                         * ]
                         *
                         * Koordinat 0-1000.
                         */
                        'mask' => $schema->array()
                            ->items(
                                $schema->array()
                                    ->items(
                                        $schema->number()
                                    )
                            )
                            ->required(),

                    ])
                )
                ->required(),
        ];
    }
}