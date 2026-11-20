<?php

namespace App\Http\Controllers\Admin;

use App\Ai\Agents\SchoolMapWallAnalyzer;
use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Wall;
use App\Support\AiWallMapElementSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Files;

class AiWallController extends Controller
{
    public function analyze(Map $map): JsonResponse
    {
        if (!$map->image) {
            return response()->json([
                'success' => false,
                'message' => 'Denah ini belum memiliki gambar.',
            ], 422);
        }

        $imagePath = public_path($map->image);

        if (!file_exists($imagePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File gambar denah tidak ditemukan.',
            ], 404);
        }

        $rooms = $map->rooms()->orderBy('id')->get();

        if ($rooms->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada ruangan. Jalankan AI Room Analysis terlebih dahulu.',
            ], 422);
        }

        try {
            $roomData = $rooms->map(fn ($room) => [
                'id' => (int) $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'floor' => $room->floor,
                'function' => $room->function,
                'x' => (float) ($room->x ?? 0),
                'y' => (float) ($room->y ?? 0),
                'width' => (float) ($room->width ?? 0),
                'height' => (float) ($room->height ?? 0),
            ])->values()->all();

            $prompt = <<<'PROMPT'
Analyze the attached ORIGINAL school map image together with the existing room geometry below.

The room geometry is already detected and should be treated as the baseline.
Do NOT simply return the four edges of every room as extra_walls.

EXISTING ROOMS:
PROMPT
                . "\n" . json_encode($roomData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                . <<<'PROMPT'

TASK A — ROOM SIDE VALIDATION
For EVERY listed room, inspect the original image and classify its four box sides:
top, right, bottom, left.

Use:
- confirmed: clearly corresponds to a visible physical wall/boundary.
- uncertain: probably a wall, but image evidence is ambiguous.
- not_wall: clearly not a physical wall.

TASK B — EXTRA WALL DETECTION
Return ONLY physical walls that are visible in the original image and are NOT already represented by the room rectangles above.
Look especially for:
- corridor walls
- exterior/building boundaries
- partitions
- walls around common spaces
- enclosed structures missed by room detection
- long structural walls connecting or surrounding multiple rooms

Do NOT return:
- the edges of a room rectangle as extra_walls
- duplicate room walls
- labels/text
- arrows
- roads
- decorative borders
- trees/bushes
- map/image borders
- shadows or graphic lines

Coordinates for extra_walls are normalized 0–100 relative to the entire image.

Be conservative and use the image itself as the source of truth.
PROMPT;

            $response = (new SchoolMapWallAnalyzer)->prompt(
                $prompt,
                provider: 'gemini',
                model: 'gemini-3.5-flash-lite',
                timeout: 120,
                attachments: [
                    Files\Image::fromPath($imagePath),
                ],
            );

            $reviews = is_array($response['room_reviews'] ?? null)
                ? $response['room_reviews']
                : [];

            $extraWalls = is_array($response['extra_walls'] ?? null)
                ? $response['extra_walls']
                : [];

            $reviewByRoom = [];
            foreach ($reviews as $review) {
                if (isset($review['room_id'])) {
                    $reviewByRoom[(int) $review['room_id']] = $review;
                }
            }

            /*
             * BASELINE WALLS
             *
             * Setiap room yang sudah terdeteksi menghasilkan 4 kandidat wall.
             * Ini membuat hasil tidak berubah-ubah setiap kali Gemini dipanggil.
             * Gemini hanya memvalidasi kualitas sisi dan mencari wall tambahan.
             */
            $baselineWalls = [];

            foreach ($rooms as $room) {
                $x = max(0, min(100, (float) ($room->x ?? 0)));
                $y = max(0, min(100, (float) ($room->y ?? 0)));
                $w = max(0, min(100 - $x, (float) ($room->width ?? 0)));
                $h = max(0, min(100 - $y, (float) ($room->height ?? 0)));

                if ($w <= 0 || $h <= 0) {
                    continue;
                }

                $review = $reviewByRoom[(int) $room->id] ?? [];

                $sides = [
                    'top' => [$x, $y, $x + $w, $y],
                    'right' => [$x + $w, $y, $x + $w, $y + $h],
                    'bottom' => [$x, $y + $h, $x + $w, $y + $h],
                    'left' => [$x, $y, $x, $y + $h],
                ];

                foreach ($sides as $side => $coords) {
                    $sideReview = $review[$side] ?? null;
                    $status = $sideReview['status'] ?? 'uncertain';

                    if (!in_array($status, ['confirmed', 'uncertain', 'not_wall'], true)) {
                        $status = 'uncertain';
                    }

                    // Jangan buang baseline hanya karena AI tidak yakin.
                    // Hanya status not_wall yang dikeluarkan.
                    if ($status === 'not_wall') {
                        continue;
                    }

                    $confidence = isset($sideReview['confidence'])
                        ? max(0, min(1, (float) $sideReview['confidence']))
                        : 0.75;

                    $reason = $sideReview['reason'] ?? null;

                    $baselineWalls[] = [
                        'room_id' => (int) $room->id,
                        'x1' => $coords[0],
                        'y1' => $coords[1],
                        'x2' => $coords[2],
                        'y2' => $coords[3],
                        'type' => 'room',
                        'side' => $side,
                        'confidence' => $confidence,
                        'reason' => $reason ?: 'Baseline dari geometry ruangan; divalidasi oleh AI Wall.',
                        'source' => 'room_baseline',
                        'validation' => $status,
                    ];
                }
            }

            $normalizedExtras = [];
            foreach ($extraWalls as $wall) {
                $x1 = max(0, min(100, (float) ($wall['x1'] ?? 0)));
                $y1 = max(0, min(100, (float) ($wall['y1'] ?? 0)));
                $x2 = max(0, min(100, (float) ($wall['x2'] ?? 0)));
                $y2 = max(0, min(100, (float) ($wall['y2'] ?? 0)));

                $length = hypot($x2 - $x1, $y2 - $y1);
                if ($length < 0.50) {
                    continue;
                }

                $roomId = isset($wall['room_id']) ? (int) $wall['room_id'] : null;
                if ($roomId !== null && !$rooms->contains('id', $roomId)) {
                    $roomId = null;
                }

                $normalizedExtras[] = [
                    'room_id' => $roomId,
                    'x1' => $x1,
                    'y1' => $y1,
                    'x2' => $x2,
                    'y2' => $y2,
                    'type' => $wall['type'] ?? 'building',
                    'side' => $wall['side'] ?? null,
                    'confidence' => max(0, min(1, (float) ($wall['confidence'] ?? 0))),
                    'reason' => $wall['reason'] ?? null,
                    'source' => 'ai_extra',
                    'validation' => 'confirmed',
                ];
            }

            // Deduplicate baseline + extra geometrically.
            $allWalls = $this->deduplicateWalls(array_merge($baselineWalls, $normalizedExtras));

            $batchId = (string) Str::uuid();

            foreach ($allWalls as &$wall) {
                $wall['ai_batch_id'] = $batchId;
                unset($wall['source'], $wall['validation']);
            }
            unset($wall);

            return response()->json([
                'success' => true,
                'message' => count($allWalls) . ' wall final siap dipreview.',
                'batch_id' => $batchId,
                'room_count' => $rooms->count(),
                'review_count' => count($reviews),
                'baseline_count' => count($baselineWalls),
                'extra_count' => count($normalizedExtras),
                'walls' => $allWalls,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI WALL V2 ANALYSIS ERROR', [
                'map_id' => $map->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menganalisis wall: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function apply(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'batch_id' => ['required', 'uuid'],
            'walls' => ['required', 'array', 'min:1'],
            'walls.*.room_id' => ['nullable', 'integer'],
            'walls.*.x1' => ['required', 'numeric', 'between:0,100'],
            'walls.*.y1' => ['required', 'numeric', 'between:0,100'],
            'walls.*.x2' => ['required', 'numeric', 'between:0,100'],
            'walls.*.y2' => ['required', 'numeric', 'between:0,100'],
            'walls.*.type' => ['nullable', 'string', 'max:50'],
            'walls.*.side' => ['nullable', 'string', 'max:50'],
            'walls.*.confidence' => ['nullable', 'numeric', 'between:0,1'],
            'walls.*.reason' => ['nullable', 'string'],
        ]);

        try {
            $count = DB::transaction(function () use ($map, $validated) {
                Wall::where('map_id', $map->id)->delete();

                $rows = [];

                foreach ($validated['walls'] as $wall) {
                    $rows[] = [
                        'map_id' => $map->id,
                        'room_id' => $wall['room_id'] ?? null,
                        'ai_batch_id' => $validated['batch_id'],
                        'x1' => $wall['x1'],
                        'y1' => $wall['y1'],
                        'x2' => $wall['x2'],
                        'y2' => $wall['y2'],
                        'type' => $wall['type'] ?? 'room',
                        'side' => $wall['side'] ?? null,
                        'confidence' => $wall['confidence'] ?? null,
                        'reason' => $wall['reason'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                Wall::insert($rows);

                // Apply AI Wall and its Digital Map mirror atomically so both
                // pages immediately use the same coordinates.
                app(AiWallMapElementSynchronizer::class)->synchronizeMapMirrors($map);

                return count($rows);
            });

            return response()->json([
                'success' => true,
                'message' => $count . ' wall berhasil diterapkan dan menggantikan hasil wall sebelumnya.',
                'count' => $count,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI WALL V2 APPLY ERROR', [
                'map_id' => $map->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menerapkan wall: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function deduplicateWalls(array $walls): array
    {
        $result = [];
        $tolerance = 0.20;

        foreach ($walls as $wall) {
            $duplicateIndex = null;

            foreach ($result as $index => $existing) {
                if ($this->sameSegment($wall, $existing, $tolerance)) {
                    $duplicateIndex = $index;
                    break;
                }
            }

            if ($duplicateIndex === null) {
                $result[] = $wall;
                continue;
            }

            $oldConfidence = (float) ($result[$duplicateIndex]['confidence'] ?? 0);
            $newConfidence = (float) ($wall['confidence'] ?? 0);

            if ($newConfidence > $oldConfidence) {
                $result[$duplicateIndex] = $wall;
            }
        }

        return $result;
    }

    private function sameSegment(array $a, array $b, float $tolerance): bool
    {
        $direct =
            $this->distance($a['x1'], $a['y1'], $b['x1'], $b['y1']) <= $tolerance &&
            $this->distance($a['x2'], $a['y2'], $b['x2'], $b['y2']) <= $tolerance;

        $reverse =
            $this->distance($a['x1'], $a['y1'], $b['x2'], $b['y2']) <= $tolerance &&
            $this->distance($a['x2'], $a['y2'], $b['x1'], $b['y1']) <= $tolerance;

        return $direct || $reverse;
    }

    private function distance(float $x1, float $y1, float $x2, float $y2): float
    {
        return hypot($x2 - $x1, $y2 - $y1);
    }
}
