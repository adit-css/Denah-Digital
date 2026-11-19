<?php

namespace App\Http\Controllers\Admin;

use App\Ai\Agents\SchoolMapWallAnalyzer;
use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Opening;
use App\Models\Wall;
use App\Support\RoomPerimeterWallBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Laravel\Ai\Files;
use Throwable;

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

            // Gemini dapat menolak request ketika kapasitas provider sedang penuh.
            // Coba ulang secara terbatas, lalu alihkan ke Groq Vision bila tersedia.
            $providerResult = $this->analyzeWallWithFallback($prompt, $roomData, $imagePath);
            $response = $providerResult['data'];

            $reviews = is_array($response['room_reviews'] ?? null)
                ? $response['room_reviews']
                : [];

            $extraWalls = is_array($response['extra_walls'] ?? null)
                ? $response['extra_walls']
                : [];

            $reviewByRoom = [];
            foreach ($reviews as $review) {
                if (is_array($review) && isset($review['room_id']) && is_numeric($review['room_id'])) {
                    $reviewByRoom[(int) $review['room_id']] = $review;
                }
            }

            /*
             * ROOM PERIMETERS
             *
             * Every Room owns four perimeter rows. Adjacent Rooms may therefore
             * have overlapping/shared geometry with different room_id values.
             * AI side reviews only affect confidence/review notes; they cannot
             * remove a side from the Room perimeter.
             */
            $perimeterBuilder = new RoomPerimeterWallBuilder();
            $baselineWalls = $perimeterBuilder->build($rooms, $reviewByRoom);

            $normalizedExtras = [];
            $rejectedExtraCounts = [
                'image_frame' => 0,
                'overlaps_room_perimeter' => 0,
                'invalid_geometry' => 0,
            ];
            foreach ($extraWalls as $wall) {
                if (!is_array($wall)) {
                    continue;
                }

                $coordinates = [
                    $wall['x1'] ?? null,
                    $wall['y1'] ?? null,
                    $wall['x2'] ?? null,
                    $wall['y2'] ?? null,
                ];
                if (count(array_filter($coordinates, 'is_numeric')) !== 4) {
                    continue;
                }

                [$x1, $y1, $x2, $y2] = array_map('floatval', $coordinates);
                if (min($x1, $y1, $x2, $y2) < 0 || max($x1, $y1, $x2, $y2) > 100) {
                    // Reject invalid provider coordinates; never clamp a guessed
                    // wall onto the map border where it could look authoritative.
                    $rejectedExtraCounts['invalid_geometry']++;
                    continue;
                }

                $length = hypot($x2 - $x1, $y2 - $y1);
                if ($length < 0.50) {
                    $rejectedExtraCounts['invalid_geometry']++;
                    continue;
                }

                $candidateGeometry = ['x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2];
                if ($this->isLikelyImageFrameWall($candidateGeometry)) {
                    $rejectedExtraCounts['image_frame']++;
                    continue;
                }
                if ($this->isCoveredByRoomPerimeter($candidateGeometry, $baselineWalls)) {
                    $rejectedExtraCounts['overlaps_room_perimeter']++;
                    continue;
                }

                $roomId = isset($wall['room_id']) ? (int) $wall['room_id'] : null;
                if ($roomId !== null && !$rooms->contains('id', $roomId)) {
                    $roomId = null;
                }

                $allowedTypes = ['outer', 'inner', 'corridor', 'building', 'partition', 'room'];
                $allowedSides = ['top', 'right', 'bottom', 'left', 'custom'];
                $normalizedExtras[] = [
                    'room_id' => $roomId,
                    'x1' => $x1,
                    'y1' => $y1,
                    'x2' => $x2,
                    'y2' => $y2,
                    'type' => in_array($wall['type'] ?? null, $allowedTypes, true) ? $wall['type'] : 'building',
                    'side' => in_array($wall['side'] ?? null, $allowedSides, true) ? $wall['side'] : null,
                    'confidence' => isset($wall['confidence']) && is_numeric($wall['confidence'])
                        ? max(0, min(1, (float) $wall['confidence']))
                        : 0,
                    'reason' => is_string($wall['reason'] ?? null) ? $wall['reason'] : null,
                    'source' => 'ai_extra',
                    'validation' => 'confirmed',
                ];
            }

            // Groq/Gemini extra walls are proposals, not verified geometry.
            // Keep the Room perimeter as the clean baseline and expose non-duplicate
            // AI extras separately so the admin must select them after visual review.
            // Shared edges from adjacent Rooms remain separate room-owned records.
            $candidateWallCount = count($baselineWalls) + count($normalizedExtras);
            $deduplicatedCandidates = $perimeterBuilder->deduplicate(array_merge($baselineWalls, $normalizedExtras));
            $deduplicatedCount = max(0, $candidateWallCount - count($deduplicatedCandidates));
            $reviewExtras = array_values(array_filter(
                $deduplicatedCandidates,
                static fn (array $wall): bool => ($wall['source'] ?? null) === 'ai_extra'
            ));
            $finalWalls = $baselineWalls;

            $batchId = (string) Str::uuid();

            foreach ($finalWalls as &$wall) {
                $wall['ai_batch_id'] = $batchId;
                unset($wall['source'], $wall['validation']);
            }
            unset($wall);

            foreach ($reviewExtras as &$wall) {
                $wall['ai_batch_id'] = $batchId;
                $wall['review_required'] = true;
                unset($wall['source'], $wall['validation']);
            }
            unset($wall);

            return response()->json([
                'success' => true,
                'message' => count($finalWalls) . ' wall perimeter Room siap dipreview. ' . count($reviewExtras) . ' kandidat tambahan menunggu pemeriksaan visual.',
                'batch_id' => $batchId,
                'room_count' => $rooms->count(),
                'review_count' => count($reviews),
                'baseline_count' => count($baselineWalls),
                'extra_count' => count($normalizedExtras),
                'raw_extra_count' => count($extraWalls),
                'rejected_extra_counts' => $rejectedExtraCounts,
                'review_extra_count' => count($reviewExtras),
                'candidate_count' => $candidateWallCount,
                'deduplicated_count' => $deduplicatedCount,
                'final_count' => count($finalWalls),
                'proposed_final_count' => count($baselineWalls) + count($reviewExtras),
                'provider' => $providerResult['provider'],
                'provider_warning' => $providerResult['warning'],
                'walls' => $finalWalls,
                'suggested_extra_walls' => $reviewExtras,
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


    /**
     * Reject long segments that sit on the outer image frame. The vision prompt
     * explicitly excludes map/image borders; these were recurring Groq false positives.
     */
    private function isLikelyImageFrameWall(array $wall): bool
    {
        $x1 = (float) $wall['x1'];
        $y1 = (float) $wall['y1'];
        $x2 = (float) $wall['x2'];
        $y2 = (float) $wall['y2'];
        $length = hypot($x2 - $x1, $y2 - $y1);
        if ($length < 12.0) {
            return false;
        }

        $horizontal = abs($y2 - $y1) <= 0.25;
        $vertical = abs($x2 - $x1) <= 0.25;

        if ($horizontal) {
            $y = ($y1 + $y2) / 2;
            return $y <= 4.0 || $y >= 96.0;
        }
        if ($vertical) {
            $x = ($x1 + $x2) / 2;
            return $x <= 3.0 || $x >= 97.0;
        }

        return false;
    }

    /**
     * Detect near-identical or almost fully overlapping AI proposals already
     * represented by Room-owned perimeter segments. This comparison deliberately
     * ignores owner only for filtering unowned AI proposals; it never merges the
     * two distinct Room-owned copies of a shared edge.
     */
    private function isCoveredByRoomPerimeter(array $candidate, array $baselineWalls): bool
    {
        $cx1 = (float) $candidate['x1'];
        $cy1 = (float) $candidate['y1'];
        $cx2 = (float) $candidate['x2'];
        $cy2 = (float) $candidate['y2'];
        $candidateHorizontal = abs($cy2 - $cy1) <= 0.25 && abs($cx2 - $cx1) > 0.25;
        $candidateVertical = abs($cx2 - $cx1) <= 0.25 && abs($cy2 - $cy1) > 0.25;
        if (!$candidateHorizontal && !$candidateVertical) {
            return false;
        }

        $candidateStart = $candidateHorizontal ? min($cx1, $cx2) : min($cy1, $cy2);
        $candidateEnd = $candidateHorizontal ? max($cx1, $cx2) : max($cy1, $cy2);
        $candidateLength = $candidateEnd - $candidateStart;
        if ($candidateLength <= 0.25) {
            return false;
        }
        $candidateAxis = $candidateHorizontal ? (($cy1 + $cy2) / 2) : (($cx1 + $cx2) / 2);

        foreach ($baselineWalls as $baseline) {
            $bx1 = (float) ($baseline['x1'] ?? 0);
            $by1 = (float) ($baseline['y1'] ?? 0);
            $bx2 = (float) ($baseline['x2'] ?? 0);
            $by2 = (float) ($baseline['y2'] ?? 0);
            $baselineHorizontal = abs($by2 - $by1) <= 0.25 && abs($bx2 - $bx1) > 0.25;
            $baselineVertical = abs($bx2 - $bx1) <= 0.25 && abs($by2 - $by1) > 0.25;
            if ($candidateHorizontal !== $baselineHorizontal || $candidateVertical !== $baselineVertical) {
                continue;
            }

            $baselineAxis = $candidateHorizontal ? (($by1 + $by2) / 2) : (($bx1 + $bx2) / 2);
            if (abs($candidateAxis - $baselineAxis) > 0.65) {
                continue;
            }

            $baselineStart = $candidateHorizontal ? min($bx1, $bx2) : min($by1, $by2);
            $baselineEnd = $candidateHorizontal ? max($bx1, $bx2) : max($by1, $by2);
            $overlap = max(0.0, min($candidateEnd, $baselineEnd) - max($candidateStart, $baselineStart));
            $baselineLength = $baselineEnd - $baselineStart;
            if ($baselineLength <= 0.25) {
                continue;
            }

            $candidateCoverage = $overlap / $candidateLength;
            $baselineCoverage = $overlap / $baselineLength;
            if ($candidateCoverage >= 0.85 && $baselineCoverage >= 0.85) {
                return true;
            }
        }

        return false;
    }

    /**
     * Run wall vision with Gemini first, then use Groq Vision when Gemini is
     * overloaded or unavailable. The perimeter builder remains authoritative
     * for the four Room sides; Groq fallback only needs to find extra walls.
     *
     * @return array{data: array, provider: string, warning: ?string}
     */
    private function analyzeWallWithFallback(string $prompt, array $roomData, string $imagePath): array
    {
        $geminiError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = (new SchoolMapWallAnalyzer())->prompt(
                    $prompt,
                    provider: 'gemini',
                    model: 'gemini-3.5-flash-lite',
                    timeout: 90,
                    attachments: [Files\Image::fromPath($imagePath)],
                );

                if (!is_array($response['room_reviews'] ?? null) || !is_array($response['extra_walls'] ?? null)) {
                    throw new \RuntimeException('Gemini mengembalikan struktur wall yang tidak lengkap.');
                }

                return [
                    'data' => $response,
                    'provider' => 'gemini',
                    'warning' => null,
                ];
            } catch (Throwable $e) {
                $geminiError = $e;
                Log::warning('AI WALL GEMINI ATTEMPT FAILED', [
                    'attempt' => $attempt,
                    'map_image' => basename($imagePath),
                    'error' => $e->getMessage(),
                ]);

                if ($attempt < 2 && $this->isTransientProviderFailure($e->getMessage())) {
                    Sleep::for(2)->seconds();
                    continue;
                }

                break;
            }
        }

        try {
            $data = $this->requestGroqExtraWalls($roomData, $imagePath);

            return [
                'data' => $data,
                'provider' => 'groq:' . (string) (env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b')),
                'warning' => 'Gemini tidak dapat menyelesaikan analisis (' . $this->shortProviderError($geminiError?->getMessage()) . '). Deteksi wall tambahan dilanjutkan menggunakan Groq; perimeter Room tetap dibuat dari geometri Room.',
            ];
        } catch (Throwable $groqError) {
            Log::error('AI WALL ALL PROVIDERS FAILED', [
                'gemini_error' => $geminiError?->getMessage(),
                'groq_error' => $groqError->getMessage(),
            ]);

            throw new \RuntimeException(
                'Gemini gagal: ' . $this->shortProviderError($geminiError?->getMessage())
                . ' | Fallback Groq gagal: ' . $this->shortProviderError($groqError->getMessage()),
                previous: $groqError,
            );
        }
    }

    /** Groq fallback intentionally returns only extra walls; Room sides are deterministic. */
    private function requestGroqExtraWalls(array $roomData, string $imagePath): array
    {
        $apiKey = config('ai.providers.groq.key') ?: config('services.groq.key') ?: env('GROQ_API_KEY');
        if (!is_string($apiKey) || trim($apiKey) === '') {
            throw new \RuntimeException('GROQ_API_KEY belum dikonfigurasi.');
        }

        $imageContents = file_get_contents($imagePath);
        if ($imageContents === false || $imageContents === '') {
            throw new \RuntimeException('Gagal membaca gambar denah untuk fallback Groq.');
        }

        $mimeType = function_exists('mime_content_type') ? mime_content_type($imagePath) : false;
        if (!is_string($mimeType) || !str_starts_with($mimeType, 'image/')) {
            $mimeType = 'image/jpeg';
        }

        $model = (string) (env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b'));
        $fallbackPrompt = <<<'PROMPT'
Analyze the attached ORIGINAL school map image.

EXISTING ROOM RECTANGLES (normalized 0–100):
PROMPT
            . "\n" . json_encode($roomData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . <<<'PROMPT'

Find ONLY clearly visible physical walls that are NOT already represented by the supplied Room rectangles. Focus on corridor walls, exterior/building boundaries, partitions, and walls around shared spaces.
Do not return Room rectangle edges, labels, arrows, roads, pathways, decorative borders, trees, shadows, image borders, or guesses.
Coordinates x1/y1/x2/y2 must be normalized 0–100 relative to the entire image. Keep the result conservative.

Return one JSON object with exactly these keys:
{"room_reviews":[],"extra_walls":[{"room_id":null,"x1":0,"y1":0,"x2":0,"y2":0,"type":"building","side":"custom","confidence":0.0,"reason":"specific visible evidence"}]}
The room_reviews array MUST be empty. Return an empty extra_walls array when no additional physical wall is clearly visible.
PROMPT;

        $encodedImage = base64_encode($imageContents);
        $lastError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::withToken($apiKey)
                    ->acceptJson()
                    ->timeout(90)
                    ->connectTimeout(15)
                    ->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => $model,
                        'messages' => [[
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $fallbackPrompt],
                                ['type' => 'image_url', 'image_url' => [
                                    'url' => 'data:' . $mimeType . ';base64,' . $encodedImage,
                                ]],
                            ],
                        ]],
                        'response_format' => ['type' => 'json_object'],
                        'temperature' => 0.1,
                        'max_completion_tokens' => 4096,
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    $decoded = $this->decodeWallJson($content);
                    if (is_array($decoded) && is_array($decoded['extra_walls'] ?? null)) {
                        return [
                            'room_reviews' => [],
                            'extra_walls' => $decoded['extra_walls'],
                        ];
                    }

                    throw new \RuntimeException('Groq mengembalikan JSON tanpa daftar extra_walls.');
                }

                $message = $response->json('error.message')
                    ?? $response->json('message')
                    ?? ('HTTP ' . $response->status());
                $lastError = new \RuntimeException('Groq HTTP ' . $response->status() . ': ' . $message);
                $messageLower = mb_strtolower((string) $message, 'UTF-8');
                $dailyQuota = str_contains($messageLower, 'per day')
                    || str_contains($messageLower, 'daily limit')
                    || str_contains($messageLower, 'daily token');
                $retryable = in_array($response->status(), [408, 429, 500, 502, 503, 504], true);

                if ($attempt < 2 && $retryable && !$dailyQuota) {
                    $retryAfter = $response->header('Retry-After');
                    $delay = is_numeric($retryAfter)
                        ? max(1, min(8, (int) $retryAfter))
                        : 3;
                    Sleep::for($delay)->seconds();
                    continue;
                }

                break;
            } catch (Throwable $e) {
                $lastError = $e;
                if ($attempt < 2 && $this->isTransientProviderFailure($e->getMessage())) {
                    Sleep::for(2)->seconds();
                    continue;
                }
                break;
            }
        }

        throw $lastError ?? new \RuntimeException('Groq gagal memproses wall tambahan.');
    }

    private function decodeWallJson(mixed $content): ?array
    {
        if (is_array($content)) {
            $decoded = $content;
        } elseif (is_string($content) && trim($content) !== '') {
            $json = trim(preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content);
            $json = preg_replace('/^```(?:json)?\s*/i', '', $json) ?? $json;
            $json = preg_replace('/\s*```$/', '', $json) ?? $json;
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                $first = strpos($json, '{');
                $last = strrpos($json, '}');
                if ($first !== false && $last !== false && $last >= $first) {
                    $decoded = json_decode(substr($json, $first, $last - $first + 1), true);
                }
            }
        } else {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function isTransientProviderFailure(string $message): bool
    {
        $message = mb_strtolower($message, 'UTF-8');
        foreach ([
            'overloaded', 'rate limit', 'too many requests', 'http 429',
            'temporarily unavailable', 'resource exhausted', 'http 502',
            'http 503', 'http 504', 'timeout', 'timed out',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function shortProviderError(?string $message): string
    {
        $message = trim((string) $message);
        return $message === '' ? 'provider tidak memberikan detail' : mb_substr($message, 0, 350);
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

        $roomIds = collect($validated['walls'])
            ->pluck('room_id')
            ->filter(fn ($id) => $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($map->rooms()->whereIn('id', $roomIds)->count() !== $roomIds->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Sebagian wall merujuk Room di luar denah ini.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($map, $validated): array {
                // Preserve stable Wall IDs so existing Opening.wall_id references
                // survive a later AI Wall re-apply.
                $existingAiWalls = Wall::query()
                    ->where('map_id', $map->id)
                    ->whereNotNull('ai_batch_id')
                    ->lockForUpdate()
                    ->get();

                $usedIds = [];
                $currentWalls = collect();
                $created = 0;
                $updated = 0;

                foreach ($validated['walls'] as $wall) {
                    $match = $this->findMatchingAiWall($existingAiWalls, $usedIds, $wall);
                    $attributes = [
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
                    ];

                    if ($match) {
                        $match->forceFill($attributes)->save();
                        $usedIds[(int) $match->id] = true;
                        $currentWalls->push($match->fresh());
                        $updated++;
                    } else {
                        $createdWall = Wall::create($attributes);
                        $currentWalls->push($createdWall);
                        $created++;
                    }
                }

                $staleIds = $existingAiWalls
                    ->reject(fn (Wall $wall) => isset($usedIds[(int) $wall->id]))
                    ->modelKeys();

                if ($staleIds !== []) {
                    // Re-link an Opening before deleting its obsolete AI Wall.
                    // If no credible replacement wall exists, keep the Opening
                    // record but clear wall_id instead of leaving a wrong link.
                    $this->reattachOpeningsFromStaleWalls($map, $staleIds, $currentWalls);
                    Wall::query()->where('map_id', $map->id)->whereIn('id', $staleIds)->delete();
                }

                return [
                    'count' => $created + $updated,
                    'created' => $created,
                    'updated' => $updated,
                    'deleted_obsolete' => count($staleIds),
                ];
            }, 3);

            return response()->json([
                'success' => true,
                'message' => $result['count'] . ' wall berhasil diterapkan. ID perimeter yang sama dipertahankan agar relasi Opening tetap terhubung.',
                'count' => $result['count'],
                'created' => $result['created'],
                'updated' => $result['updated'],
                'deleted_obsolete' => $result['deleted_obsolete'],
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


    /** Match an incoming AI wall to a prior AI record without changing its ID. */
    private function findMatchingAiWall($existingWalls, array $usedIds, array $incoming): ?Wall
    {
        $roomId = isset($incoming['room_id']) ? (int) $incoming['room_id'] : null;
        $side = $incoming['side'] ?? null;
        $type = $incoming['type'] ?? 'room';

        $candidates = $existingWalls->filter(function (Wall $wall) use ($usedIds, $roomId, $side, $type): bool {
            if (isset($usedIds[(int) $wall->id])) {
                return false;
            }

            if (($wall->room_id === null ? null : (int) $wall->room_id) !== $roomId) {
                return false;
            }

            // A Room perimeter has a stable (room_id, side, type) identity.
            if ($roomId !== null && in_array($side, ['top', 'right', 'bottom', 'left'], true) && $type === 'room') {
                return $wall->type === 'room' && $wall->side === $side;
            }

            return $wall->type === $type && ($wall->side ?? null) === $side;
        });

        if ($candidates->isEmpty()) {
            return null;
        }

        // Perimeters match by identity even when their coordinates changed.
        if ($roomId !== null && in_array($side, ['top', 'right', 'bottom', 'left'], true) && $type === 'room') {
            return $candidates->sortBy(fn (Wall $wall) => $this->segmentDifference($wall, $incoming))->first();
        }

        // Extra AI walls have no stable side identity. Match only near-identical
        // segments to avoid accidentally reusing the ID of another wall.
        $best = $candidates
            ->map(fn (Wall $wall) => ['wall' => $wall, 'difference' => $this->segmentDifference($wall, $incoming)])
            ->sortBy('difference')
            ->first();

        return $best && $best['difference'] <= 0.8 ? $best['wall'] : null;
    }

    private function segmentDifference(Wall $existing, array $incoming): float
    {
        $direct = hypot((float) $existing->x1 - (float) $incoming['x1'], (float) $existing->y1 - (float) $incoming['y1'])
            + hypot((float) $existing->x2 - (float) $incoming['x2'], (float) $existing->y2 - (float) $incoming['y2']);
        $reverse = hypot((float) $existing->x1 - (float) $incoming['x2'], (float) $existing->y1 - (float) $incoming['y2'])
            + hypot((float) $existing->x2 - (float) $incoming['x1'], (float) $existing->y2 - (float) $incoming['y1']);

        return min($direct, $reverse);
    }

    /** @param array<int> $staleWallIds */
    private function reattachOpeningsFromStaleWalls(Map $map, array $staleWallIds, $currentWalls): void
    {
        $staleWallOwners = Wall::query()
            ->where('map_id', $map->id)
            ->whereIn('id', $staleWallIds)
            ->pluck('room_id', 'id');

        $openings = Opening::query()
            ->where('map_id', $map->id)
            ->whereIn('wall_id', $staleWallIds)
            ->lockForUpdate()
            ->get();

        foreach ($openings as $opening) {
            $centerX = is_numeric($opening->x) ? (float) $opening->x
                : ((float) ($opening->x1 ?? 0) + (float) ($opening->x2 ?? 0)) / 2;
            $centerY = is_numeric($opening->y) ? (float) $opening->y
                : ((float) ($opening->y1 ?? 0) + (float) ($opening->y2 ?? 0)) / 2;

            $previousWallRoomId = $staleWallOwners->get((int) $opening->wall_id);
            $preferredRoomId = $opening->room_id !== null
                ? (int) $opening->room_id
                : ($previousWallRoomId !== null ? (int) $previousWallRoomId : null);

            $candidates = $currentWalls;
            if ($preferredRoomId !== null) {
                // Keep the link inside the previous Room owner. This matters
                // when a shared edge intentionally has two overlapping rows.
                $candidates = $candidates->where('room_id', $preferredRoomId);
            }

            $bestWall = null;
            $bestDistance = INF;
            foreach ($candidates as $wall) {
                $distance = $this->distanceToSegment(
                    $centerX,
                    $centerY,
                    (float) $wall->x1,
                    (float) $wall->y1,
                    (float) $wall->x2,
                    (float) $wall->y2,
                );
                if ($distance < $bestDistance) {
                    $bestDistance = $distance;
                    $bestWall = $wall;
                }
            }

            $values = [
                'wall_id' => $bestWall && $bestDistance <= 3.0 ? $bestWall->id : null,
            ];
            if ($opening->room_id === null && $preferredRoomId !== null && $bestWall && $bestDistance <= 3.0) {
                $values['room_id'] = $preferredRoomId;
            }

            $opening->forceFill($values)->save();
        }
    }

    private function distanceToSegment(float $px, float $py, float $x1, float $y1, float $x2, float $y2): float
    {
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $lengthSquared = ($dx * $dx) + ($dy * $dy);
        if ($lengthSquared <= 0.0000001) {
            return hypot($px - $x1, $py - $y1);
        }

        $t = max(0.0, min(1.0, ((($px - $x1) * $dx) + (($py - $y1) * $dy)) / $lengthSquared));
        return hypot($px - ($x1 + ($t * $dx)), $py - ($y1 + ($t * $dy)));
    }

}
