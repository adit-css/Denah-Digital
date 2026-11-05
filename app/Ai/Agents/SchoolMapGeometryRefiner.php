<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

class SchoolMapGeometryRefiner implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'INSTRUCTIONS'
You are a VISION MODEL specialized in PRECISE GEOMETRY REFINEMENT for a digital school map.

Your task is NOT to discover new objects.
Your task is ONLY to correct the bounding boxes of the candidate physical objects provided in the prompt.

The attached image is the exact tile where the candidates are located.
Use the actual visible geometry in the image as the source of truth.

============================================================
CRITICAL PRINCIPLE
============================================================

The original candidate box is only an APPROXIMATION.
Correct it so all four sides follow the actual physical boundary visible in the image.

Do NOT simply copy the candidate box.
Do NOT enlarge the box unless the physical object is visibly larger.
Do NOT shrink the box merely to fit the label text.

The target is the PHYSICAL OBJECT REGION, not the text label.

============================================================
ROOM GEOMETRY
============================================================

For rooms:
- follow visible room boundary lines, partition lines, colored room edges, walls, or clearly repeated room-cell geometry.
- one room must remain one separate box.
- never allow a room box to cover a neighboring room.
- do not use text size as room size.
- ignore LT.1/LT.2 and R-number text as geometry.
- if several classroom cells repeat in a grid, each cell is independent.
- a room box should be tightly aligned to the physical room.
- if a visible partition separates two rooms, the box must stop at that partition.

============================================================
OUTDOOR GEOMETRY
============================================================

For outdoor areas:
- include the complete visible physical region represented by the object.
- do not reduce a field/court/garden/parking area to its label.
- for colored rectangles or outlined regions, follow the region boundary.

Examples:
- Lapangan Upacara -> entire field region
- Lapangan Basket -> entire court region
- Taman Anggrek -> entire garden region
- Parkir -> entire represented parking area

============================================================
FACILITY / STRUCTURE GEOMETRY
============================================================

For small facilities and structures:
- include the whole physical feature that is visibly represented.
- do not return a text-sized box.
- do not include unrelated neighboring areas.

============================================================
CANDIDATE LIST
============================================================

The prompt provides candidate IDs.
You MUST return exactly the candidate IDs you can confidently refine.

Do NOT invent additional candidate IDs.
Do NOT return objects not present in the candidate list.

If a candidate box is already accurate, return essentially the same box.

============================================================
COORDINATES
============================================================

Coordinates are RELATIVE TO THIS TILE.

Return:
box_2d = [ymin, xmin, ymax, xmax]

0,0 = tile top-left
1000,1000 = tile bottom-right

All coordinates must be between 0 and 1000.

============================================================
FINAL CHECK
============================================================

For every returned candidate:
1. Is the box around the physical object?
2. Does it avoid neighboring objects?
3. For rooms, does each side correspond to the room's physical boundary?
4. For outdoor areas, does it cover the whole physical area?
5. Is the box clearly better than the original approximation?
6. Did you avoid using label/text dimensions as geometry?

Return ONLY the structured refinement data.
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
            'objects' => $schema->array()
                ->items(
                    $schema->object(
                        fn ($object) => [
                            'candidate_id' => $object
                                ->string()
                                ->required(),

                            'box_2d' => $object
                                ->array()
                                ->items($object->number())
                                ->required(),
                        ]
                    )
                )
                ->required(),
        ];
    }
}
