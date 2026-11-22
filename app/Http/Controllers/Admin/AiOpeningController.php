<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Opening;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use App\Support\OpeningWallRecommendationBuilder;

class AiOpeningController extends Controller
{
    /**
     * Analisis pintu, bukaan, dan gerbang dari denah.
     */
    public function analyze(Map $map): JsonResponse
    {
        $analysisStartedAt = microtime(true);

        try {
            if (!$map->image) {
                return response()->json([
                    'success' => false,
                    'message' => 'Map belum memiliki gambar denah.',
                ], 422);
            }

            $imagePath = public_path($map->image);

            if (!File::exists($imagePath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gambar denah tidak ditemukan: '.$map->image,
                ], 422);
            }

            $rooms = $map->rooms()->orderBy('id')->get();
            $walls = $map->walls()->orderBy('id')->get();

            if ($rooms->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Belum ada ruangan pada map ini.',
                ], 422);
            }

            if ($walls->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terapkan wall terlebih dahulu.',
                ], 422);
            }

            $roomData = $rooms->map(fn ($room) => [
                'id' => (int) $room->id,
                'name' => (string) ($room->name ?? ''),
                'code' => (string) ($room->code ?? ''),
                'floor' => is_string($room->floor) && trim($room->floor) !== '' ? trim($room->floor) : null,
                'x' => (float) $room->x,
                'y' => (float) $room->y,
                'w' => (float) $room->width,
                'h' => (float) $room->height,
                'function' => (string) ($room->function ?? ''),
                'requires_door' => $room->requires_door,
            ])->values()->all();

            $wallData = $walls->map(fn ($wall) => [
                'id' => (int) $wall->id,
                'room_id' => $wall->room_id
                    ? (int) $wall->room_id
                    : null,
                'x1' => (float) $wall->x1,
                'y1' => (float) $wall->y1,
                'x2' => (float) $wall->x2,
                'y2' => (float) $wall->y2,
                'side' => $wall->side ? (string) $wall->side : null,
            ])->values()->all();

            // Geometry suggestions are generated from saved Room/Wall relationships,
            // independently from visual AI detections. They must remain visibly marked
            // as recommendations and always require manual selection.
            $roomWallRecommendationBuilder = new OpeningWallRecommendationBuilder();
            $roomWallRecommendations = $roomWallRecommendationBuilder->build($roomData, $wallData);
            $roomWallRecommendationDiagnostics = $roomWallRecommendationBuilder->diagnostics();

            $prompt = <<<'PROMPT'
You are a careful visual detector of doors, openings, and gates in a school floor-plan image.

Analyze the ORIGINAL FLOOR PLAN IMAGE as the primary evidence. Room and wall coordinates are only for mapping a visibly detected symbol to the correct existing geometry. Each room row carries its stored floor value; preserve the exact room ID/floor association. Never infer a floor from vertical position in the image.

ROOMS:
__ROOMS__

WALLS:
__WALLS__

VISUAL DETECTION RULES:
- Inspect the full image systematically from top to bottom and left to right. Examine every visible building block, enclosed room, room entrance, corridor access, gate, and other passage.
- Look for door leaves, swing arcs, short strokes across a wall gap, door frames, narrow breaks in a wall, entrance symbols, and visibly drawn gates. Small doors may be faint; zoom visual attention to each room edge and report a small symbol when its shape and placement support a real opening.
- Report doors, room-access doors, gates, and pass-through openings when supported by visible evidence in the drawing. Do not omit a visible candidate merely because its symbol is small or less prominent than the gates.
- Do NOT infer a door because two rooms touch, share a wall, are labelled LT.1/LT.2, are vertically aligned, or follow a repeated layout.
- Do NOT create outside entrances based only on room function, corridor proximity, symmetry, or a guessed access route.
- Do NOT assume every room needs a door on a particular side. Check each candidate against the actual image symbol.
- Do NOT treat room borders, blue editor handles, labels, basketball lines, court markings, parking markings, or wall intersections as doors.
- A parking area alone is not evidence of a gate. A gate must have a visible gate/opening symbol or other clear visual indication.
- Gate-related text such as GERBANG, PINTU, MASUK, or KELUAR identifies a nearby label, not an opening by itself. Place the candidate center on the separately visible gap or gate mark; do not transfer a label to another wall or room edge.
- Return one candidate per distinct visible physical mark. Do not output alternate coordinate estimates for the same mark. Multiple candidates on one wall are allowed only for separately visible marks.
- A reason must describe the mark at the reported coordinate. Do not use a gate label elsewhere in the drawing to justify a candidate.
- For each candidate, report evidence_type, evidence_description, evidence_x, and evidence_y for the specific physical mark. evidence_x/y use the same full-image coordinates as x/y and must be within 1.5 percentage points of the opening center.
- Both reason and evidence_description MUST describe the actual visible geometry, not merely the object's function or location. State concrete details only when visible: for example, a short bar crossing a wall gap, two parallel gate leaves, a rectangular frame, a visible hinge with a curved swing arc, or a break in the wall line. For a gate, do not write only “gate symbol”, “entrance gate”, or a nearby GERBANG/PINTU label; describe the actual bars, leaves, posts, frame, or gap that can be seen. Never invent shape details to satisfy this rule.
- Generic phrases such as “visible door leaf symbol and swing arc” are insufficient without a specific description of the mark. If the physical shape cannot be described confidently, omit the candidate rather than assigning a generic evidence claim.
- When evidence is faint but identifiable, include the candidate with lower confidence and describe the visible mark. Omit only when the image does not provide a defensible visual indication; never replace uncertainty with a guessed door.

GEOMETRY RULES:
- Every candidate must use an existing wall ID from the supplied WALLS list.
- The opening center must lie on that wall segment and on the edge of the associated room.
- x/y are normalized percentages from 0 to 100 over the original image; x increases rightward and y downward.
- side must match the selected room edge and wall orientation.
- Assign only the room actually served by the visible opening. Never duplicate one physical opening for adjacent rooms.
- Only use type door, opening, or gate. Use swing none if direction is not visible.

CONFIDENCE:
- Score only the visible evidence, not how plausible a door would be.
- Use 0.80-0.95 for a clearly visible symbol, 0.60-0.79 for a faint but identifiable symbol.
- Never use 1.00. Never give confidence to a candidate based only on room adjacency or a floor-label pattern.

COMPLETENESS CHECK:
- Do not stop after finding the most prominent gates. Independently inspect classroom blocks, labs, offices, toilets, canteen, common spaces, building entrances, and other enclosed areas.
- For each visible room, inspect its top, right, bottom, and left edges where those edges appear in the image. Include multiple openings on one edge only when each is separately visible.
- Distinguish door symbols from room borders, labels, map borders, editor overlays, and sports/parking markings.
- Before returning, check that each candidate has a visual indication in the image and that its center can be matched to a supplied wall. Never invent a wall ID or move a candidate to a wall merely to make it fit.
- If part of the drawing cannot be inspected, say so in a top-level "coverage_notes" array rather than implying that the scan was complete.
PROMPT;

            // Data ringkas untuk prompt AI: posisi tetap dipertahankan,
            // tetapi nama properti JSON dihilangkan agar token input jauh lebih kecil.
            // Format room: [id, name, code, x, y, width, height, stored_floor]
            // Format wall: [id, room_id, x1, y1, x2, y2]
            $promptRoomData = array_map(static fn (array $r) => [
                $r['id'], $r['name'], $r['code'],
                round($r['x'], 2), round($r['y'], 2),
                round($r['w'], 2), round($r['h'], 2), $r['floor'],
            ], $roomData);

            $promptWallData = array_map(static fn (array $w) => [
                $w['id'], $w['room_id'],
                round($w['x1'], 2), round($w['y1'], 2),
                round($w['x2'], 2), round($w['y2'], 2),
            ], $wallData);

            $prompt = str_replace(
                ['__ROOMS__', '__WALLS__'],
                [
                    'Format setiap room: [id,name,code,x,y,width,height,stored_floor]. Data: ' . json_encode($promptRoomData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'Format setiap wall: [id,room_id,x1,y1,x2,y2]. Data: ' . json_encode($promptWallData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                $prompt
            );


$batchId = (string) Str::uuid();

$imageContents = File::get($imagePath);
$imageMime = File::mimeType($imagePath) ?: 'image/jpeg';

if (!str_starts_with($imageMime, 'image/')) {
    throw new \RuntimeException('File denah bukan gambar yang valid.');
}

$imageBase64 = base64_encode($imageContents);

// Wajib menyertakan format JSON yang dibutuhkan proses validasi berikutnya.
$prompt .= <<<'JSON_PROMPT'

JSON OUTPUT REQUIREMENTS:
Return valid JSON only, without Markdown fences or extra commentary.
The root object must contain an "openings" array.
Each opening must contain:
room_id, wall_id, x, y, width, height, type, side, swing,
confidence, reason, evidence_type, evidence_description, evidence_x, evidence_y.
Use numeric room_id and wall_id matching the supplied data.
Use null only when a room cannot genuinely be identified.
Never invent wall IDs. Coordinates must be normalized percentages.
The evidence fields must identify a physical mark (door_leaf, swing_arc, frame, wall_gap, gate_mark, or other) and its location in full-image normalized coordinates. The root object may also contain "coverage_notes", an array describing any image areas that could not be inspected or mapped reliably. Use an empty array when the full image was inspected.
JSON_PROMPT;


// Groq scans spatial crops; Gemini remains a single full-source-image fallback.
$data = null;
$providerUsed = null;
$errors = [];
$sparseCandidateData = null;
$sparseCandidateProvider = null;
$roomsRequiringDoorCount = $rooms->filter(function ($room): bool {
    if ($room->requires_door !== null) {
        return (bool) $room->requires_door;
    }

    $description = mb_strtolower(implode(' ', array_filter([
        $room->name,
        $room->function,
    ])), 'UTF-8');

    // Keep the sparse-result heuristic aligned with Room–Door Mapping:
    // outdoor/open facilities are not expected to have room-entry doors.
    return !preg_match(
        '/lapangan|taman|parkir|padmasana|tugu|gerbang|bak sampah|halaman|upacara|basket|area terbuka|koridor/i',
        $description
    );
})->count();
// Align the reported expected Room count with the geometry builder, which now
// includes any enclosed Room with four valid perimeter sides even if an old
// requires_door=false flag was saved before this broader first-pass workflow.
$roomsRequiringDoorCount = (int) ($roomWallRecommendationDiagnostics['rooms_requiring_door'] ?? $roomsRequiringDoorCount);
// This is only a sparse visual-scan warning threshold, not an estimate
// that a certain percentage of rooms must contain drawn door symbols.
$minimumExpected = 2;
$groqCoverage = [
    'status' => 'not_attempted',
    'planned_batches' => 0,
    'completed_batches' => 0,
    'failed_batches' => 0,
    'unattempted_batches' => 0,
];
$geminiCoverage = [
    'status' => 'not_attempted',
    'scope' => 'not_attempted',
    'planned_areas' => 0,
    'completed_areas' => 0,
    'failed_areas' => 0,
    'unattempted_areas' => 0,
];
$coverageWarnings = [];
$groqCurrentBatch = null;
$groqRequestStartedAt = null;
$groqRequestDurationMs = null;
$groqGlobalCooldownMs = 0;
$groqCooldownScheduledByBatch = null;
$groqCooldownResponseContext = [];

$decodeOpenings = function ($content) use (&$decodeOpenings): ?array {
    if (is_array($content)) {
        $decoded = $content;
    } elseif (is_string($content) && trim($content) !== '') {
        $jsonText = trim(preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content);
        $jsonText = preg_replace('/^```(?:json)?\s*/i', '', $jsonText) ?? $jsonText;
        $jsonText = preg_replace('/\s*```$/', '', $jsonText) ?? $jsonText;
        $decoded = json_decode($jsonText, true);
        if (!is_array($decoded)) {
            $firstBrace = strpos($jsonText, '{');
            $lastBrace = strrpos($jsonText, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace >= $firstBrace) {
                $decoded = json_decode(substr($jsonText, $firstBrace, $lastBrace - $firstBrace + 1), true);
            }
        }
    } else {
        return null;
    }

    if (!is_array($decoded)) return null;
    if (array_is_list($decoded)) return ['openings' => $decoded];
    foreach (['openings', 'detected_openings', 'doors', 'candidates'] as $key) {
        if (isset($decoded[$key]) && is_array($decoded[$key])) {
            $items = isset($decoded[$key]['x'], $decoded[$key]['y']) && !array_is_list($decoded[$key])
                ? [$decoded[$key]]
                : $decoded[$key];
            return ['openings' => $items, 'coverage_notes' => $decoded['coverage_notes'] ?? []];
        }
    }
    foreach (['data', 'result'] as $key) {
        if (isset($decoded[$key]) && is_array($decoded[$key])) {
            $nested = $decodeOpenings($decoded[$key]);
            if ($nested !== null) return $nested;
        }
    }
    if (isset($decoded['x'], $decoded['y'])) return ['openings' => [$decoded]];

    return null;
};
$extractCoverageNotes = static function (mixed $notes): array {
    if (is_string($notes) && trim($notes) !== '') {
        return [trim($notes)];
    }

    if (!is_array($notes)) {
        return [];
    }

    return array_values(array_filter(
        $notes,
        static fn ($note): bool => is_string($note) && trim($note) !== ''
    ));
};

// Prompt fallback Groq lebih ringkas, tetapi tetap menggunakan kebijakan visual
// yang sama dengan prompt Gemini: deteksi simbol yang terlihat, tanpa inferensi.
// Nama room dipertahankan agar kandidat dapat dipetakan ke room yang benar.
// Format string super-ringkas untuk menekan token input Groq:
// room: id|stored_floor|label|x,y,w,h ; wall: id|x1,y1,x2,y2.
// Nama dipendekkan ke label penting supaya label LT.1/LT.2 tetap terbaca.
$fallbackRoomRecords = [];
$fallbackRoomGeometry = [];
foreach ($promptRoomData as $r) {
    $name = trim(preg_replace('/\s+/', ' ', (string) $r[1]) ?? (string) $r[1]);
    $name = mb_substr($name, 0, 18);
    $id = (int) $r[0];
    $fallbackRoomRecords[$id] = implode('|', [
        $id, $r[7] ?? '-', $name,
        round((float) $r[3], 2), round((float) $r[4], 2),
        round((float) $r[5], 2), round((float) $r[6], 2),
    ]);
    $fallbackRoomGeometry[$id] = [
        'x' => (float) $r[3], 'y' => (float) $r[4],
        'w' => (float) $r[5], 'h' => (float) $r[6],
    ];
}
$fallbackRooms = array_values($fallbackRoomRecords);
$fallbackWalls = array_map(static fn (array $w): string => implode('|', [
    $w[0], $w[1] ?? '-',
    round((float) $w[2], 2), round((float) $w[3], 2),
    round((float) $w[4], 2), round((float) $w[5], 2),
]), $promptWallData);

// Inspect overlapping tiles of the original source image (up to twelve for high-resolution plans). Coordinates in
// each tile are crop-local percentages and are mapped back before validation.
$openingAreaPlan = $this->buildOpeningAnalysisAreas($imageContents, $imageMime, $wallData, $roomData);
$openingAreas = $openingAreaPlan['areas'];
$groqCoverage['planned_areas'] = $openingAreaPlan['planned_count'];
$groqCoverage['completed_areas'] = 0;
$groqCoverage['failed_areas'] = count($openingAreaPlan['failed']);
$groqCoverage['unattempted_areas'] = max(0, $openingAreaPlan['planned_count'] - count($openingAreaPlan['failed']));
$groqCoverage['crop_grid'] = $openingAreaPlan['grid'];
$areaPreparationNotes = array_merge(
    $openingAreaPlan['notes'],
    array_map(
        static fn (array $failure): string => 'Crop ' . $failure['crop_id'] . ' tidak dapat diperiksa: ' . $failure['reason'],
        $openingAreaPlan['failed']
    )
);
$groqFailureNotes = [];

$fallbackPromptTemplate = <<<'PROMPT'
Inspect only the attached floor-plan crop. Find door, room-access, pass-through, and gate marks that are visibly drawn in this crop. The crop is taken from the original map; do not infer a symbol from room function, adjacency, labels, or expected access.
All x/y/width/height coordinates are normalized percentages (0-100) over the ATTACHED CROP, not the full image. Use only wall and room rows supplied for this crop; their geometry is also expressed in crop coordinates.
ROOM rows: id|stored_floor|label|x|y|width|height: __ROOMS__
The room ID determines its stored floor. Preserve that exact association; never infer a floor from vertical image position or neighboring room labels.
WALL rows available for this batch: id|room_id|x1|y1|x2|y2: __WALLS__
Return JSON: {"openings":[{"room_id":number,"wall_id":number,"x":number,"y":number,"width":number,"height":number,"type":"door|opening|gate","side":"top|right|bottom|left","swing":"in|out|both|none","confidence":number,"reason":string,"evidence_type":"door_leaf|swing_arc|frame|wall_gap|gate_mark|other","evidence_description":string,"evidence_x":number,"evidence_y":number}],"coverage_notes":[]}
RULES: The center must lie on the selected supplied wall and room edge. No adjacency/shared-edge inference, including LT.1/LT.2. Ignore editor handles/labels, room outlines, sports and parking markings. GERBANG/PINTU/MASUK/KELUAR text is never evidence by itself. For every candidate, identify a specific physical mark and separately report its evidence point in crop percentages; it must be within 1.5 crop percentage points of the opening center. Both reason and evidence_description must state concrete visible geometry (such as bars, parallel gate leaves, posts, a frame, a wall gap, a hinge, or a curved arc) only when that shape is actually visible. For a gate, a label or the phrase “gate symbol” alone is not enough. “Visible door symbol”, “door leaf and swing arc”, or a nearby text label without a distinct mark description is generic and does not qualify. Omit candidates without a localized, specifically described physical mark. Return one candidate per physical mark; no alternate estimates. Different openings on one wall are allowed when distinct marks are visible. Confidence reflects only visual appearance, never geometry or labels. Never use confidence 1.00. coverage_notes must identify crop parts that cannot be inspected.
PROMPT;

// Provider utama: Groq. Hasil Groq hanya dianggap lengkap jika setiap batch
// menghasilkan JSON valid. Bila ada batch gagal atau hasil terlalu jarang,
// lanjutkan ke Gemini dengan gambar dan daftar geometri lengkap.
if (!is_array($data)) {
    $groqKey = config('services.groq.key') ?: env('GROQ_API_KEY');
    if ($groqKey) {
        try {
            // One spatial crop per request keeps both image payload and geometry prompt bounded.
            $wallBatches = $openingAreas;
            $mergedOpenings = [];
            $batchErrors = [];
            $totalBatches = $openingAreaPlan['planned_count'];
            $maxGroqAttempts = 3;
            // A8: allow normal ITPM Retry-After values (commonly 11-15s) while
            // keeping retries and each global cooldown bounded.
            $maxGroqRetryWaitMs = 65000;
            $maxGroqGlobalCooldownMs = 65000;
            $groqDailyQuotaExhausted = false;
            $groqCoverage['planned_batches'] = $totalBatches;
            $groqCoverage['status'] = 'in_progress';
            $groqCoverage['planned_areas'] = $openingAreaPlan['planned_count'];
            $groqCoverage['failed_batches'] = count($openingAreaPlan['failed']);
            $groqCoverage['failed_areas'] = count($openingAreaPlan['failed']);
            $groqCoverage['completed_areas'] = 0;
            $groqCoverage['unattempted_areas'] = 0;
            $groqCoverage['crop_grid'] = $openingAreaPlan['grid'];
            $groqCoverageNotes = [];

            foreach ($openingAreaPlan['failed'] as $areaFailure) {
                $batchErrors[] = $areaFailure['crop_id'] . ': ' . $areaFailure['reason'];
                Log::warning('AI OPENING CROP PREPARATION FAILED', [
                    'map_id' => $map->id,
                    'batch_id' => $batchId,
                    'crop_id' => $areaFailure['crop_id'],
                    'reason' => $areaFailure['reason'],
                ]);
            }

            foreach ($wallBatches as $batchIndex => $area) {
                $wallBatch = $area['wall_records'];
                $groqCurrentBatch = $batchIndex + 1;
                $groqRetryWaitedMs = 0;
                $batchAttemptCount = 0;
                $batchStartedAt = microtime(true);
                $batchDailyQuotaExhausted = false;
                $batchRequestException = null;
                // Room/wall rows were clipped to this crop when its geometry was prepared.
                $batchRooms = $area['room_records'];
                $batchPrompt = str_replace(
                    ['__ROOMS__', '__WALLS__'],
                    [implode(';', $batchRooms), implode(';', $wallBatch)],
                    $fallbackPromptTemplate
                );
                $response = null;
                for ($attempt = 1; $attempt <= $maxGroqAttempts; $attempt++) {
                    // A 429 cooldown is global: consume it before any subsequent
                    // Groq call, including a retry and the next crop.
                    if ($groqGlobalCooldownMs > 0) {
                        $cooldownWaitMs = $groqGlobalCooldownMs;
                        Log::warning('AI OPENING GROQ GLOBAL COOLDOWN WAIT', [
                            'map_id' => $map->id,
                            'batch_id' => $batchId,
                            'crop_id' => $area['crop_id'],
                            'batch' => $batchIndex + 1,
                            'scheduled_by_batch' => $groqCooldownScheduledByBatch,
                            'cooldown_ms' => $cooldownWaitMs,
                            'reason' => 'previous_http_429',
                            ...$groqCooldownResponseContext,
                        ]);
                        Sleep::for($cooldownWaitMs)->milliseconds();
                        $groqGlobalCooldownMs = 0;
                        $groqCooldownScheduledByBatch = null;
                        $groqCooldownResponseContext = [];
                    }

                    $groqRequestStartedAt = microtime(true);
                    $batchAttemptCount++;
                    $response = null;
                    try {
                        $response = Http::withToken($groqKey)->acceptJson()
                        ->timeout(75)->connectTimeout(10)
                        ->post('https://api.groq.com/openai/v1/chat/completions', [
                            'model' => env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b'),
                            'messages' => [[
                                'role' => 'user',
                                'content' => [
                                    ['type' => 'text', 'text' => $batchPrompt],
                            ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $area['mime_type'] . ';base64,' . $area['image_base64']]],
                                ],
                            ]],
                            'response_format' => ['type' => 'json_object'],
                            'temperature' => 0.1,
                            'max_completion_tokens' => 768, // Keep one crop response below Groq's common OTPM ceiling.
                        ]);
                    } catch (\Throwable $e) {
                        $groqRequestDurationMs = (int) round((microtime(true) - $groqRequestStartedAt) * 1000);
                        $batchRequestException = $e;
                        Log::warning('AI OPENING GROQ BATCH REQUEST EXCEPTION', [
                            'map_id' => $map->id,
                            'batch_id' => $batchId,
                            'crop_id' => $area['crop_id'],
                            'batch' => $batchIndex + 1,
                            'batch_count' => $totalBatches,
                            'attempt' => $attempt,
                            'max_attempts' => $maxGroqAttempts,
                            'exception_class' => get_class($e),
                            'result' => 'request_exception',
                            ...$this->providerExceptionLogContext(
                                $groqRequestDurationMs,
                                $groqRequestStartedAt,
                                $e->getMessage()
                            ),
                        ]);
                        break;
                    }
                    $groqRequestDurationMs = (int) round((microtime(true) - $groqRequestStartedAt) * 1000);
                    if ($response->status() !== 429) {
                        break;
                    }

                    $quotaContext = $this->groqQuotaClassification($response);
                    if ($quotaContext['classification'] === 'daily_token_quota_exhausted') {
                        $groqDailyQuotaExhausted = true;
                        $batchDailyQuotaExhausted = true;
                        $groqCoverage['stop_reason'] = 'daily_token_quota_exhausted';
                        $groqCoverage['quota'] = $quotaContext;
                        Log::warning('AI OPENING GROQ RETRY SKIPPED', [
                            'map_id' => $map->id,
                            'batch_id' => $batchId,
                            'crop_id' => $area['crop_id'],
                            'batch' => $batchIndex + 1,
                            'attempt' => $attempt,
                            'reason' => 'daily_token_quota_exhausted',
                            'quota' => $quotaContext,
                            'max_attempts' => $maxGroqAttempts,
                            ...$this->providerResponseLogContext($response, $groqRequestDurationMs),
                        ]);
                        break;
                    }

                    $retryAfterMs = $this->retryAfterMilliseconds($response->header('Retry-After'));
                    if ($quotaContext['classification'] === 'itpm_limit') {
                        // The generic x-ratelimit-reset-tokens header can describe
                        // a different token bucket and may misleadingly say 1ms.
                        // For an input-token-per-minute 429, honor a useful Retry-After
                        // or body hint; otherwise wait for a full rolling minute before
                        // retrying instead of burning the next crop against the same cap.
                        if ($retryAfterMs === null || $retryAfterMs < 5000) {
                            $retryAfterMs = $this->providerRetryDelayFromMessage($this->providerErrorMessage($response))
                                ?? 60000;
                        }
                    } elseif ($retryAfterMs === null) {
                        $retryAfterMs = $this->providerResetMilliseconds($response->header('x-ratelimit-reset-tokens'));
                    }
                    $remainingWaitMs = max(0, $maxGroqRetryWaitMs - $groqRetryWaitedMs);
                    if ($retryAfterMs === null) {
                        $backoffMs = 1000 * (2 ** ($attempt - 1));
                        $waitMs = min($remainingWaitMs, $maxGroqGlobalCooldownMs, $backoffMs + random_int(0, 500));
                    } else {
                        $waitMs = min($retryAfterMs, $maxGroqGlobalCooldownMs);
                    }

                    $retryAfterExceedsBatchBudget = $retryAfterMs !== null
                        && $retryAfterMs > $remainingWaitMs;
                    $retryAfterExceedsGlobalCap = $retryAfterMs !== null
                        && $retryAfterMs > $maxGroqGlobalCooldownMs;
                    $canRetryBatch = $attempt < $maxGroqAttempts
                        && !$retryAfterExceedsBatchBudget
                        && !$retryAfterExceedsGlobalCap
                        && ($retryAfterMs !== null || $waitMs > 0);

                    // Store the cooldown even if this batch will not be retried;
                    // the next batch must respect the provider's rate window too.
                    $groqGlobalCooldownMs = max($groqGlobalCooldownMs, $waitMs);
                    $groqCooldownScheduledByBatch = $batchIndex + 1;
                    $groqCooldownResponseContext = $this->providerResponseLogContext(
                        $response,
                        $groqRequestDurationMs
                    );

                    $retryDecision = $canRetryBatch ? 'retry_batch' : 'skip_batch_retry';
                    $retryReason = $attempt >= $maxGroqAttempts
                        ? 'max_attempts_reached'
                        : ($retryAfterExceedsBatchBudget
                            ? 'retry_after_exceeds_batch_wait_budget'
                            : ($retryAfterExceedsGlobalCap
                                ? 'retry_after_exceeds_global_cooldown_cap'
                                : (!$canRetryBatch ? 'retry_wait_budget_exhausted' : null)));

                    Log::warning($canRetryBatch
                        ? 'AI OPENING GROQ RATE LIMIT RETRY'
                        : 'AI OPENING GROQ RETRY SKIPPED', [
                        'map_id' => $map->id,
                        'batch_id' => $batchId,
                        'crop_id' => $area['crop_id'],
                        'batch' => $batchIndex + 1,
                        'attempt' => $attempt,
                        'next_attempt' => $canRetryBatch ? $attempt + 1 : null,
                        'max_attempts' => $maxGroqAttempts,
                        'decision' => $retryDecision,
                        'reason' => $retryReason,
                        'rate_limit_classification' => $quotaContext['classification'],
                        'quota' => $quotaContext,
                        'retry_after_ms' => $retryAfterMs,
                        'global_cooldown_ms' => $waitMs,
                        'cooldown_scope' => 'global_before_next_groq_request',
                        'cumulative_batch_retry_wait_ms' => $canRetryBatch
                            ? $groqRetryWaitedMs + $waitMs
                            : $groqRetryWaitedMs,
                        'max_retry_wait_ms' => $maxGroqRetryWaitMs,
                        'max_global_cooldown_ms' => $maxGroqGlobalCooldownMs,
                        ...$groqCooldownResponseContext,
                    ]);

                    if (!$canRetryBatch) {
                        break;
                    }
                    $groqRetryWaitedMs += $waitMs;
                }

                if (!$response || !$response->successful()) {
                    $providerErrorMessage = $response
                        ? $this->providerErrorMessage($response)
                        : $this->sanitizeProviderErrorMessage($batchRequestException?->getMessage() ?? 'request failed');
                    $quotaClassification = $response && $response->status() === 429
                        ? $this->groqQuotaClassification($response)['classification']
                        : null;
                    $msg = 'batch ' . ($batchIndex + 1) . '/' . $totalBatches . ' HTTP ' . ($response?->status() ?? 'no response')
                        . ($quotaClassification ? ' [' . $quotaClassification . ']' : '')
                        . ': ' . $providerErrorMessage;
                    $batchErrors[] = $msg;
                    $groqFailureNotes[] = 'Crop ' . $area['crop_id'] . ' gagal pada Groq (HTTP '
                        . ($response?->status() ?? 'no response')
                        . ($quotaClassification ? ', ' . $quotaClassification : '')
                        . '): ' . mb_substr($providerErrorMessage, 0, 180);
                    $groqCoverage['failed_batches']++;
                    Log::warning('AI OPENING GROQ BATCH FAILED', [
                        'map_id' => $map->id, 'batch_id' => $batchId,
                        'crop_id' => $area['crop_id'], 'batch' => $batchIndex + 1,
                        'batch_count' => $totalBatches, 'wall_rows' => count($wallBatch),
                        'prompt_characters' => mb_strlen($batchPrompt, 'UTF-8'),
                        'crop_width_px' => $area['width'],
                        'crop_height_px' => $area['height'],
                        'crop_payload_bytes' => (int) (strlen($area['image_base64']) * 0.75),
                        'status' => $response ? $response->status() : null,
                        'result' => 'failed',
                        'attempts' => $batchAttemptCount,
                        'batch_duration_ms' => (int) round((microtime(true) - $batchStartedAt) * 1000),
                        'daily_quota_exhausted' => $batchDailyQuotaExhausted,
                        ...($response
                            ? $this->providerResponseLogContext($response, $groqRequestDurationMs)
                            : $this->providerExceptionLogContext(
                                $groqRequestDurationMs,
                                $groqRequestStartedAt,
                                $batchRequestException?->getMessage() ?? 'request failed'
                            )),
                    ]);
                    if ($groqDailyQuotaExhausted) {
                        foreach (array_slice($wallBatches, $batchIndex + 1) as $unattemptedArea) {
                            $groqFailureNotes[] = 'Crop ' . $unattemptedArea['crop_id'] . ' belum dicoba karena kuota harian Groq habis.';
                            Log::warning('AI OPENING GROQ CROP NOT ATTEMPTED', [
                                'map_id' => $map->id,
                                'batch_id' => $batchId,
                                'crop_id' => $unattemptedArea['crop_id'],
                                'reason' => 'daily_token_quota_exhausted',
                            ]);
                        }
                        break;
                    }
                    continue;
                }

                $decodedBatch = $decodeOpenings($response->json('choices.0.message.content'));
                if (!is_array($decodedBatch)) {
                    $batchErrors[] = 'batch ' . ($batchIndex + 1) . '/' . $totalBatches . ' memberi JSON tidak valid';
                    $groqFailureNotes[] = 'Crop ' . $area['crop_id'] . ' gagal karena respons Groq bukan JSON valid.';
                    $groqCoverage['failed_batches']++;
                    Log::warning('AI OPENING GROQ BATCH FAILED', [
                        'map_id' => $map->id,
                        'batch_id' => $batchId,
                        'crop_id' => $area['crop_id'],
                        'batch' => $batchIndex + 1,
                        'batch_count' => $totalBatches,
                        'crop_width_px' => $area['width'],
                        'crop_height_px' => $area['height'],
                        'crop_payload_bytes' => (int) (strlen($area['image_base64']) * 0.75),
                        'result' => 'invalid_json',
                        'attempts' => $batchAttemptCount,
                        'batch_duration_ms' => (int) round((microtime(true) - $batchStartedAt) * 1000),
                        ...$this->providerResponseLogContext($response, $groqRequestDurationMs),
                    ]);
                    continue;
                }

                $groqCoverage['completed_batches']++;
                Log::info('AI OPENING GROQ BATCH SUCCEEDED', [
                    'map_id' => $map->id,
                    'batch_id' => $batchId,
                    'crop_id' => $area['crop_id'],
                    'batch' => $batchIndex + 1,
                    'batch_count' => $totalBatches,
                    'result' => 'succeeded',
                    'attempts' => $batchAttemptCount,
                    'opening_count' => count($decodedBatch['openings'] ?? []),
                    'crop_width_px' => $area['width'],
                    'crop_height_px' => $area['height'],
                    'crop_payload_bytes' => (int) (strlen($area['image_base64']) * 0.75),
                    'prompt_characters' => mb_strlen($batchPrompt, 'UTF-8'),
                    'batch_duration_ms' => (int) round((microtime(true) - $batchStartedAt) * 1000),
                    ...$this->providerResponseLogContext($response, $groqRequestDurationMs),
                ]);
                $groqCoverageNotes = array_merge(
                    $groqCoverageNotes,
                    $extractCoverageNotes($decodedBatch['coverage_notes'] ?? [])
                );
                foreach (($decodedBatch['openings'] ?? []) as $opening) {
                    if (!is_array($opening)) {
                        continue;
                    }

                    // Jangan menggabungkan kandidat hanya karena memakai wall dan sisi
                    // yang sama; satu wall dapat memiliki lebih dari satu pintu.
                    $opening['_source_provider'] = 'groq';
                    $opening['_crop_id'] = $area['crop_id'];
                    $opening = $this->mapOpeningFromCrop($opening, $area);
                    $mergedOpenings[] = $opening;
                }
            }

            $groqCoverage['unattempted_batches'] = max(
                0,
                $totalBatches - $groqCoverage['completed_batches'] - $groqCoverage['failed_batches']
            );
            $groqCoverage['completed_areas'] = $groqCoverage['completed_batches'];
            $groqCoverage['failed_areas'] = $groqCoverage['failed_batches'];
            $groqCoverage['unattempted_areas'] = $groqCoverage['unattempted_batches'];

            if (
                $groqCoverage['failed_batches'] === 0 &&
                $groqCoverage['unattempted_batches'] === 0 &&
                !$groqDailyQuotaExhausted
            ) {
                $data = [
                    'openings' => $mergedOpenings,
                    'coverage_notes' => array_values(array_unique($groqCoverageNotes)),
                ];
                $providerUsed = 'groq:' . env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b') . ':batched';
                $groqCoverage['status'] = 'complete';
                Log::info('AI OPENING GROQ BATCHES COMPLETED', [
                    'map_id' => $map->id, 'batch_id' => $batchId, 'batch_count' => $totalBatches,
                    'wall_count' => count($fallbackWalls), 'opening_count' => count($mergedOpenings),
                    'batch_errors' => $batchErrors,
                ]);

                if (count($mergedOpenings) < $minimumExpected) {
                    $sparseCandidateData = $data;
                    $sparseCandidateProvider = $providerUsed;
                    Log::warning('AI OPENING GROQ RESULT SUSPICIOUSLY SPARSE', [
                        'map_id' => $map->id,
                        'opening_count' => count($mergedOpenings),
                        'minimum_expected' => $minimumExpected,
                    ]);
                    $data = null;
                    $providerUsed = null;
                }
            } else {
                $groqCoverage['status'] = $mergedOpenings !== [] ? 'partial' : 'failed';
                $summary = $groqDailyQuotaExhausted
                    ? 'Kuota harian Groq habis; hasil parsial tidak akan ditandai lengkap.'
                    : 'Tidak semua batch Groq berhasil; hasil parsial tidak akan ditandai lengkap.';
                $errors[] = $summary . ($batchErrors ? ' ' . implode(' | ', array_slice($batchErrors, 0, 3)) : '');
                if ($mergedOpenings !== []) {
                    $sparseCandidateData = ['openings' => $mergedOpenings];
                    $sparseCandidateProvider = 'groq:' . env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b') . ':partial';
                }

                Log::warning('AI OPENING GROQ COVERAGE INCOMPLETE', [
                    'map_id' => $map->id,
                    'planned_batches' => $groqCoverage['planned_batches'],
                    'completed_batches' => $groqCoverage['completed_batches'],
                    'failed_batches' => $groqCoverage['failed_batches'],
                    'unattempted_batches' => $groqCoverage['unattempted_batches'],
                    'partial_opening_count' => count($mergedOpenings),
                ]);
            }
        } catch (\Throwable $e) {
            $safeMessage = $this->sanitizeProviderErrorMessage($e->getMessage());
            $errors[] = 'Groq: ' . $safeMessage;
            $groqCoverage['status'] = 'failed';
            Log::warning('AI OPENING GROQ REQUEST EXCEPTION', [
                'map_id' => $map->id,
                'batch' => $groqCurrentBatch,
                'exception_class' => get_class($e),
                ...$this->providerExceptionLogContext($groqRequestDurationMs, $groqRequestStartedAt, $safeMessage),
            ]);
        }
    } else {
        $errors[] = 'Groq API key belum dikonfigurasi.';
        $groqCoverage['status'] = 'unavailable';
    }
}



// Gemini dipanggil bila Groq gagal menyelesaikan batch atau hasilnya tampak jarang.
if (!is_array($data)) {
    $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY') ?: env('GOOGLE_API_KEY');
    $geminiModel = env('GEMINI_VISION_MODEL', 'gemini-3.8-flash');
    if ($geminiKey) {
        $geminiCoverage['status'] = 'in_progress';
        $geminiCoverage['scope'] = 'full_original_image_fallback';
        $geminiCoverage['planned_areas'] = 1;
        $geminiCoverage['unattempted_areas'] = 1;
        $geminiTimeoutRetries = 0;
        $maxGeminiTimeoutRetries = 1;
        $geminiTimeoutRetryDelaySeconds = 2;
        $maxGeminiAttempts = 4;
        $skipGeminiBackoffForNextAttempt = false;
        // Retry terbatas untuk gangguan sementara Gemini. Jangan retry berulang
        // pada kuota harian habis; 503/500/502/504 diberi backoff bertahap.
        for ($attempt = 0; $attempt < $maxGeminiAttempts && !is_array($data); $attempt++) {
            try {
                if ($attempt > 0 && !$skipGeminiBackoffForNextAttempt) {
                    $backoffSeconds = [3, 8][$attempt - 1] ?? 8;
                    sleep($backoffSeconds);
                }
                $skipGeminiBackoffForNextAttempt = false;
                $geminiRequestStartedAt = microtime(true);
                $geminiRequestDurationMs = null;
                $response = Http::acceptJson()->timeout(120)->connectTimeout(10)->post(
                    'https://generativelanguage.googleapis.com/v1beta/models/' . $geminiModel . ':generateContent?key=' . urlencode($geminiKey),
                    [
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                                ['inlineData' => ['mimeType' => $imageMime, 'data' => $imageBase64]],
                            ],
                        ]],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'responseMimeType' => 'application/json',
                            'thinkingConfig' => ['thinkingLevel' => 'low'],
                            'maxOutputTokens' => 8192,
                        ],
                    ]
                );
                $geminiRequestDurationMs = (int) round((microtime(true) - $geminiRequestStartedAt) * 1000);
                Log::info('AI OPENING GEMINI ATTEMPT RESPONSE RECEIVED', [
                    'map_id' => $map->id,
                    'provider' => 'gemini',
                    'model' => $geminiModel,
                    'batch_id' => $batchId,
                    'crop_id' => 'full-image-fallback',
                    'attempt' => $attempt + 1,
                    'source_image_bytes' => strlen($imageContents),
                    'prompt_characters' => mb_strlen($prompt, 'UTF-8'),
                    ...$this->providerResponseLogContext($response, $geminiRequestDurationMs),
                ]);

                if (!$response->successful()) {
                    $status = $response->status();
                    $message = (string) ($response->json('error.message') ?? $response->body());
                    $safeMessage = $this->sanitizeProviderErrorMessage($message);
                    $geminiCoverage['status'] = 'failed';
                    $geminiCoverage['failed_areas'] = 1;
                    $geminiCoverage['unattempted_areas'] = 0;
                    $errors[] = 'Gemini HTTP ' . $status . ': ' . $safeMessage;
                    Log::warning('AI OPENING GEMINI ATTEMPT FAILED', [
                        'map_id' => $map->id, 'provider' => 'gemini', 'model' => $geminiModel, 'batch_id' => $batchId,
                        'crop_id' => 'full-image-fallback', 'attempt' => $attempt + 1, 'status' => $status,
                        ...$this->providerResponseLogContext($response, $geminiRequestDurationMs),
                    ]);
                    $temporaryServerError = in_array($status, [500, 502, 503, 504], true);
                    $retryableShortRateLimit = $status === 429
                        && $attempt < 1
                        && !str_contains(strtolower($message), 'quota')
                        && !str_contains(strtolower($message), 'per day');

                    if ($attempt >= 2 || (!$temporaryServerError && !$retryableShortRateLimit)) {
                        break;
                    }
                    continue;
                }

                $candidate = $response->json('candidates.0');
                $parts = data_get($candidate, 'content.parts', []);
                $texts = is_array($parts)
                    ? array_values(array_filter(array_map(
                        static fn ($part) => is_array($part) && is_string($part['text'] ?? null) ? $part['text'] : null,
                        $parts
                    )))
                    : [];
                $content = $texts !== [] ? implode("\n", $texts) : (
                    data_get($candidate, 'content.text') ?? data_get($candidate, 'text')
                );
                $decoded = $decodeOpenings($content);
                if (is_array($decoded)) {
                    $rawIdCounts = $this->openingIdentifierPresenceCounts($decoded['openings']);
                    Log::info('AI OPENING GEMINI RAW CANDIDATE SHAPE', [
                        'map_id' => $map->id,
                        'batch_id' => $batchId,
                        'provider' => 'gemini',
                        'model' => $geminiModel,
                        'crop_id' => 'full-image-fallback',
                        'raw_characters' => is_string($content) ? mb_strlen($content, 'UTF-8') : 0,
                        'candidate_count' => count($decoded['openings']),
                        'identifier_presence' => $rawIdCounts,
                        'candidate_keys' => isset($decoded['openings'][0]) && is_array($decoded['openings'][0])
                            ? array_keys($decoded['openings'][0])
                            : [],
                    ]);
                    foreach ($decoded['openings'] as &$opening) {
                        if (is_array($opening)) {
                            $opening['_source_provider'] = 'gemini';
                            $opening['_crop_id'] = 'full-image-fallback';
                        }
                    }
                    unset($opening);

                    $data = $decoded;
                    $providerUsed = 'gemini:' . $geminiModel;
                    $geminiCoverage['status'] = 'complete';
                    $geminiCoverage['request_processed'] = true;
                    $geminiCoverage['scope'] = 'full_source_image_request_only';
                    $geminiCoverage['completed_areas'] = 1;
                    $geminiCoverage['failed_areas'] = 0;
                    $geminiCoverage['unattempted_areas'] = 0;
                    $geminiCoverage['coverage_notes'] = $extractCoverageNotes($decoded['coverage_notes'] ?? []);
                } else {
                    $geminiCoverage['status'] = 'invalid_response';
                    $geminiCoverage['failed_areas'] = 1;
                    $geminiCoverage['unattempted_areas'] = 0;
                    $finishReason = $this->sanitizeProviderIdentifier($candidate['finishReason'] ?? null) ?? 'UNKNOWN';
                    $errors[] = 'Gemini memberi JSON tidak valid (finishReason=' . $finishReason . ').';
                    Log::warning('AI OPENING GEMINI INVALID OUTPUT', [
                        'map_id' => $map->id, 'provider' => 'gemini', 'model' => $geminiModel, 'batch_id' => $batchId,
                        'crop_id' => 'full-image-fallback', 'attempt' => $attempt + 1,
                        'finish_reason' => $finishReason,
                        'content_characters' => is_string($content) ? mb_strlen($content, 'UTF-8') : 0,
                    ]);
                    break;
                }
            } catch (\Throwable $e) {
                $geminiCoverage['status'] = 'failed';
                $geminiCoverage['failed_areas'] = 1;
                $geminiCoverage['unattempted_areas'] = 0;
                $safeMessage = $this->sanitizeProviderErrorMessage($e->getMessage());
                $errors[] = 'Gemini: ' . $safeMessage;
                $isTransportTimeout = $e instanceof ConnectionException
                    && preg_match('/(?:cURL error 28\b|operation timed out|timed out|timeout)/i', $e->getMessage()) === 1;
                $shouldRetryTimeout = $isTransportTimeout
                    && $geminiTimeoutRetries < $maxGeminiTimeoutRetries
                    && ($attempt + 1) < $maxGeminiAttempts;
                Log::warning('AI OPENING GEMINI EXCEPTION', [
                    'map_id' => $map->id,
                    'provider' => 'gemini',
                    'model' => $geminiModel,
                    'batch_id' => $batchId,
                    'crop_id' => 'full-image-fallback',
                    'attempt' => $attempt + 1,
                    'exception_class' => get_class($e),
                    'retry_decision' => $shouldRetryTimeout ? 'retry_transport_timeout' : 'do_not_retry',
                    ...$this->providerExceptionLogContext(
                        isset($geminiRequestDurationMs) ? $geminiRequestDurationMs : null,
                        $geminiRequestStartedAt ?? null,
                        $safeMessage
                    ),
                ]);

                if ($shouldRetryTimeout) {
                    $geminiTimeoutRetries++;
                    Log::warning('AI OPENING GEMINI TIMEOUT RETRY', [
                        'map_id' => $map->id,
                        'provider' => 'gemini',
                        'model' => $geminiModel,
                        'batch_id' => $batchId,
                        'crop_id' => 'full-image-fallback',
                        'attempt' => $attempt + 1,
                        'next_attempt' => $attempt + 2,
                        'timeout_retry' => $geminiTimeoutRetries,
                        'max_timeout_retries' => $maxGeminiTimeoutRetries,
                        'retry_delay_seconds' => $geminiTimeoutRetryDelaySeconds,
                        ...$this->providerExceptionLogContext(
                            isset($geminiRequestDurationMs) ? $geminiRequestDurationMs : null,
                            $geminiRequestStartedAt ?? null,
                            $safeMessage
                        ),
                    ]);
                    $skipGeminiBackoffForNextAttempt = true;
                    Sleep::for($geminiTimeoutRetryDelaySeconds)->seconds();
                    continue;
                }

                if ($isTransportTimeout) {
                    Log::warning('AI OPENING GEMINI TIMEOUT RETRY SKIPPED', [
                        'map_id' => $map->id,
                        'attempt' => $attempt + 1,
                        'reason' => 'timeout_retry_limit_reached',
                        'timeout_retries' => $geminiTimeoutRetries,
                        'max_timeout_retries' => $maxGeminiTimeoutRetries,
                        ...$this->providerExceptionLogContext(
                            isset($geminiRequestDurationMs) ? $geminiRequestDurationMs : null,
                            $geminiRequestStartedAt ?? null,
                            $safeMessage
                        ),
                    ]);
                    break;
                }

                // Only HTTP 5xx responses and the specific timeout branch above
                // are retryable. Other exception classes are terminal.
                break;
            }
        }
    } else {
        $errors[] = 'Gemini API key belum dikonfigurasi.';
        $geminiCoverage['status'] = 'unavailable';
    }

}

// Pertahankan kandidat Groq yang tersimpan sebagai hasil parsial/jarang ketika
// Gemini memberi hasil. Kedua set akan melewati validasi dan deduplikasi yang sama.
if (
    is_array($data) && isset($data['openings']) && is_array($data['openings']) &&
    is_array($sparseCandidateData) && isset($sparseCandidateData['openings']) &&
    is_array($sparseCandidateData['openings'])
) {
    $groqCandidates = array_map(static function ($opening): mixed {
        if (is_array($opening)) {
            $opening['_source_provider'] = 'groq';
        }

        return $opening;
    }, $sparseCandidateData['openings']);

    $geminiCandidates = array_map(static function ($opening): mixed {
        if (is_array($opening)) {
            $opening['_source_provider'] = 'gemini';
        }

        return $opening;
    }, $data['openings']);

    $data['openings'] = array_merge($groqCandidates, $geminiCandidates);
    $data['coverage_notes'] = array_values(array_unique(array_merge(
        $extractCoverageNotes($sparseCandidateData['coverage_notes'] ?? []),
        $extractCoverageNotes($data['coverage_notes'] ?? [])
    )));
    $providerUsed = ($sparseCandidateProvider ?: 'groq:sparse') . '+' . ($providerUsed ?: 'gemini');

    Log::info('AI OPENING PROVIDER CANDIDATES MERGED', [
        'map_id' => $map->id,
        'groq_candidates' => count($groqCandidates),
        'gemini_candidates' => count($geminiCandidates),
        'combined_candidates' => count($data['openings']),
        'groq_coverage_status' => $groqCoverage['status'],
    ]);
}

// Tandai hasil sedikit sebagai belum meyakinkan. Jika Gemini juga tidak dapat
// memperbaiki hasil, hasil kandidat tetap dapat dipreview dengan status peringatan.
if (is_array($data) && isset($data['openings']) && is_array($data['openings'])) {
    if (count($data['openings']) < $minimumExpected) {
        $sparseCandidateData = $data;
        $sparseCandidateProvider = $providerUsed;
        Log::warning('AI OPENING RESULT SUSPICIOUSLY SPARSE; TRYING FALLBACK', [
            'map_id' => $map->id, 'provider' => $providerUsed,
            'opening_count' => count($data['openings']), 'minimum_expected' => $minimumExpected,
        ]);
        $data = null;
        $providerUsed = null;
    }
}

if ((!is_array($data) || !isset($data['openings']) || !is_array($data['openings']))
    && is_array($sparseCandidateData)) {
    $data = $sparseCandidateData;
    $providerUsed = $sparseCandidateProvider ?: 'previous-provider-sparse-result';
    Log::warning('AI OPENING USING SPARSE RESULT BECAUSE FALLBACKS DID NOT IMPROVE IT', [
        'map_id' => $map->id, 'opening_count' => count($data['openings'] ?? []),
        'provider' => $providerUsed,
    ]);
}

if (!is_array($data) || !isset($data['openings']) || !is_array($data['openings'])) {
    Log::error('AI OPENING ALL PROVIDERS FAILED', [
        'map_id' => $map->id,
        'errors' => $errors,
        'prompt_characters' => mb_strlen($prompt, 'UTF-8'),
        'fallback_prompt_template_characters' => mb_strlen($fallbackPromptTemplate, 'UTF-8'),
        'fallback_room_count' => count($fallbackRooms),
        'fallback_wall_count' => count($fallbackWalls),
        'room_count' => count($roomData),
        'wall_count' => count($wallData),
    ]);
    if ($roomWallRecommendations !== []) {
        $suggestions = array_map(static function (array $candidate) use ($batchId): array {
            $candidate['ai_batch_id'] = $batchId;
            $candidate['crop_id'] = 'room-wall-geometry';
            return $candidate;
        }, $roomWallRecommendations);
        $providerFailureSummary = 'Provider AI tidak berhasil memeriksa gambar. Sistem tetap membuat saran posisi dari hubungan Room–Wall; saran ini bukan deteksi visual pintu.';
        $coverage = [
            'status' => 'provider_failed_room_wall_recommendations_only',
            'provider_scan_complete' => false,
            'detection_completeness' => 'not_assessed_provider_failed',
            'provider' => 'room_wall_geometry_only',
            'minimum_expected_for_review' => $minimumExpected,
            'rooms_requiring_door' => $roomsRequiringDoorCount,
            'raw_candidates' => 0,
            'validated_candidates' => 0,
            'room_wall_recommendations' => count($suggestions),
            'visual_candidates' => 0,
            'pixel_verified_candidates' => 0,
            'unverified_candidates' => count($suggestions),
            'duplicate_candidates_merged' => 0,
            'review_required_candidates' => count($suggestions),
            'areas' => [
                'planned' => $groqCoverage['planned_areas'] ?? 0,
                'completed' => $groqCoverage['completed_areas'] ?? 0,
                'failed' => $groqCoverage['failed_areas'] ?? 0,
                'unattempted' => $groqCoverage['unattempted_areas'] ?? 0,
            ],
            'suspiciously_sparse' => false,
            'groq' => $groqCoverage,
            'gemini' => $geminiCoverage,
            'notes' => [$providerFailureSummary, ...$errors],
        ];
        $diagnostics = [
            'raw_candidates' => 0,
            'normalized_candidates' => 0,
            'normalization_failed_candidates' => 0,
            'room_id_missing_before_normalization' => 0,
            'room_id_missing_after_normalization' => 0,
            'wall_id_missing_before_normalization' => 0,
            'wall_id_missing_after_normalization' => 0,
            'room_ids_recovered' => 0,
            'wall_ids_recovered' => 0,
            'geometry_valid_candidates' => 0,
            'geometry_rejected_candidates' => 0,
            'room_wall_recommendations_generated' => count($suggestions),
            'room_wall_recommendations_merged' => count($suggestions),
            'visual_final_candidates' => 0,
            'final_candidates' => count($suggestions),
            'review_required_candidates' => count($suggestions),
            'provider_localized_evidence_candidates' => 0,
            'pixel_verified_candidates' => 0,
            'unverified_candidates' => count($suggestions),
            'planned_areas' => $groqCoverage['planned_areas'] ?? 0,
            'completed_areas' => $groqCoverage['completed_areas'] ?? 0,
            'failed_areas' => $groqCoverage['failed_areas'] ?? 0,
            'unattempted_areas' => $groqCoverage['unattempted_areas'] ?? 0,
            'rejected' => [],
        ];

        Log::warning('AI OPENING PROVIDERS FAILED; RETURNING ROOM WALL RECOMMENDATIONS ONLY', [
            'map_id' => $map->id,
            'batch_id' => $batchId,
            'recommendation_count' => count($suggestions),
            'provider_errors' => $errors,
        ]);

        return response()->json([
            'success' => true,
            'message' => $providerFailureSummary . ' ' . count($suggestions) . ' saran geometri tersedia untuk pemeriksaan manual.',
            'batch_id' => $batchId,
            'opening_count' => count($suggestions),
            'openings' => array_values($suggestions),
            'coverage' => $coverage,
            'diagnostics' => $diagnostics,
            'geometry_recommendation_diagnostics' => $roomWallRecommendationDiagnostics,
        ]);
    }

    throw new \RuntimeException('Semua provider AI gagal. ' . implode(' | ', $errors));
}

Log::info('AI OPENING PROVIDER SUCCESS', [
    'map_id' => $map->id,
    'batch_id' => $batchId,
    'provider' => $providerUsed,
    'opening_count' => count($data['openings']),
    'prompt_characters' => mb_strlen($prompt, 'UTF-8'),
    'elapsed_seconds' => round(
        microtime(true) - $analysisStartedAt,
        2
    ),
]);

            Log::info('AI OPENING STRUCTURED OUTPUT', [
                'map_id' => $map->id,
                'batch_id' => $batchId,
                'structured_type' => get_debug_type($data),
                'structured_data' => $data,
            ]);

            $rawOpenings = is_array($data)
                ? ($data['openings'] ?? [])
                : [];

            $identifierNormalization = $this->normalizeOpeningCandidateIdentifiers(
                $rawOpenings,
                $roomData,
                $wallData
            );
            $rawOpenings = $identifierNormalization['candidates'];
            Log::info('AI OPENING IDENTIFIER NORMALIZATION', [
                'map_id' => $map->id,
                'batch_id' => $batchId,
                'provider' => $providerUsed,
                ...$identifierNormalization['diagnostics'],
            ]);

            $roomLookup = $rooms->keyBy('id');
            $wallLookup = $walls->keyBy('id');

            $rejectionReasons = [
                'invalid_candidate',
                'missing_room_id',
                'missing_wall_id',
                'room_not_found',
                'wall_not_found',
                'room_wall_mismatch',
                'invalid_room_geometry',
                'invalid_wall_geometry',
                'invalid_coordinates',
                'projection_outside_wall',
                'candidate_too_far_from_wall',
                'wall_not_on_room_edge',
                'wall_orientation_mismatch',
                'outside_room_edge_range',
                'low_confidence',
                'duplicate_same_wall',
                'duplicate_cross_wall',
                'ambiguous_room_geometry_match',
                'no_room_geometry_match',
                'ambiguous_wall_geometry_match',
                'no_wall_geometry_match',
            ];
            $rejected = array_fill_keys($rejectionReasons, 0);
            $processedCandidates = 0;
            $geometryValidCandidates = 0;
            $wallRecoveries = 0;
            $rejectedGeometryDetails = [];
            $geometryValidOpenings = [];
            $wallSegments = [];

            foreach ($walls as $wall) {
                $wallSegments[(int) $wall->id] = [
                    'x1' => (float) $wall->x1,
                    'y1' => (float) $wall->y1,
                    'x2' => (float) $wall->x2,
                    'y2' => (float) $wall->y2,
                ];
            }

            $reject = static function (string $reason) use (&$rejected): void {
                $rejected[$reason]++;
            };

            foreach ($rawOpenings as $candidateIndex => $candidate) {
                $processedCandidates++;

                if (!is_array($candidate)) {
                    $reject('invalid_candidate');
                    continue;
                }
                if (($candidate['_invalid_crop_coordinates'] ?? false) === true) {
                    $reject('invalid_coordinates');
                    continue;
                }
                if (is_array($candidate['_normalization_errors'] ?? null) && $candidate['_normalization_errors'] !== []) {
                    foreach ($candidate['_normalization_errors'] as $normalizationError) {
                        if (isset($rejected[$normalizationError])) $reject($normalizationError);
                    }
                    continue;
                }

                if (!isset($candidate['room_id'])) {
                    $reject('missing_room_id');
                    continue;
                }
                if (!is_numeric($candidate['room_id'])) {
                    $reject('invalid_candidate');
                    continue;
                }
                if (!isset($candidate['wall_id'])) {
                    $reject('missing_wall_id');
                    continue;
                }
                if (!is_numeric($candidate['wall_id'])) {
                    $reject('invalid_candidate');
                    continue;
                }

                $roomId = (int) $candidate['room_id'];
                $wallId = (int) $candidate['wall_id'];
                $originalReportedWallId = $wallId;
                $room = $roomLookup->get($roomId);
                if (!$room) {
                    $reject('room_not_found');
                    continue;
                }
                $wall = $wallLookup->get($wallId);
                $wallAssociationMismatch = $wall && $wall->room_id !== null && (int) $wall->room_id !== $roomId;
                if (!$wall || $wallAssociationMismatch) {
                    $candidateX = $candidate['x'] ?? null;
                    $candidateY = $candidate['y'] ?? null;
                    $replacementWallData = is_numeric($candidateX) && is_numeric($candidateY)
                        ? $this->findUniqueOpeningWallForRoom((float) $candidateX, (float) $candidateY, $roomId, $roomData, $wallData)
                        : null;
                    $replacementWall = $replacementWallData
                        ? $wallLookup->get((int) $replacementWallData['id'])
                        : null;

                    if ($replacementWall) {
                        $oldWallId = $wallId;
                        $wall = $replacementWall;
                        $wallId = (int) $replacementWall->id;
                        $candidate['wall_id'] = $wallId;
                        $wallRecoveries++;
                        Log::warning('AI OPENING WALL ID RECOVERED FROM ROOM GEOMETRY', [
                            'map_id' => $map->id,
                            'candidate_index' => $candidateIndex,
                            'room_id' => $roomId,
                            'reported_wall_id' => $oldWallId,
                            'recovered_wall_id' => $wallId,
                        ]);
                    } elseif (!$wall) {
                        $reject('wall_not_found');
                        continue;
                    } else {
                        $reject('room_wall_mismatch');
                        continue;
                    }
                }

                if (
                    !is_numeric($room->x) || !is_numeric($room->y) ||
                    !is_numeric($room->width) || !is_numeric($room->height)
                ) {
                    $reject('invalid_room_geometry');
                    continue;
                }

                $rx = (float) $room->x;
                $ry = (float) $room->y;
                $rw = (float) $room->width;
                $rh = (float) $room->height;

                if (
                    !is_finite($rx) || !is_finite($ry) ||
                    !is_finite($rw) || !is_finite($rh) ||
                    $rw <= 0 || $rh <= 0 ||
                    $rx < 0 || $ry < 0 ||
                    ($rx + $rw) > 100 || ($ry + $rh) > 100
                ) {
                    $reject('invalid_room_geometry');
                    continue;
                }

                if (
                    !is_numeric($wall->x1) || !is_numeric($wall->y1) ||
                    !is_numeric($wall->x2) || !is_numeric($wall->y2)
                ) {
                    $reject('invalid_wall_geometry');
                    continue;
                }

                $x1 = (float) $wall->x1;
                $y1 = (float) $wall->y1;
                $x2 = (float) $wall->x2;
                $y2 = (float) $wall->y2;
                $dx = $x2 - $x1;
                $dy = $y2 - $y1;
                $wallLength = hypot($x2 - $x1, $y2 - $y1);

                if (
                    !is_finite($wallLength) ||
                    $wallLength <= 0.000001 ||
                    min($x1, $x2, $y1, $y2) < 0 ||
                    max($x1, $x2, $y1, $y2) > 100
                ) {
                    $reject('invalid_wall_geometry');
                    continue;
                }

                if (
                    !isset($candidate['x'], $candidate['y']) ||
                    !is_numeric($candidate['x']) ||
                    !is_numeric($candidate['y'])
                ) {
                    $reject('invalid_coordinates');
                    continue;
                }

                $rawX = (float) $candidate['x'];
                $rawY = (float) $candidate['y'];
                if (
                    !is_finite($rawX) || !is_finite($rawY) ||
                    $rawX < 0 || $rawX > 100 ||
                    $rawY < 0 || $rawY > 100
                ) {
                    $reject('invalid_coordinates');
                    continue;
                }

                $projection = $this->projectOpeningCenterToWall(
                    $rawX,
                    $rawY,
                    $x1,
                    $y1,
                    $x2,
                    $y2
                );

                if ($projection['status'] !== 'valid') {
                    // AI may name a neighboring/incorrect segment for the correct Room.
                    // Reassign only when exactly one other persisted Wall belonging to
                    // this same Room geometrically matches the candidate and Room edge.
                    $reportedProjection = $projection;
                    $replacementWallData = $this->findUniqueOpeningWallForRoom(
                        $rawX,
                        $rawY,
                        $roomId,
                        $roomData,
                        $wallData,
                        $wallId
                    );
                    $replacementWall = $replacementWallData
                        ? $wallLookup->get((int) $replacementWallData['id'])
                        : null;

                    if ($replacementWall) {
                        $wall = $replacementWall;
                        $wallId = (int) $replacementWall->id;
                        $candidate['wall_id'] = $wallId;
                        $x1 = (float) $wall->x1;
                        $y1 = (float) $wall->y1;
                        $x2 = (float) $wall->x2;
                        $y2 = (float) $wall->y2;
                        $dx = $x2 - $x1;
                        $dy = $y2 - $y1;
                        $wallLength = hypot($dx, $dy);
                        $projection = $this->projectOpeningCenterToWall($rawX, $rawY, $x1, $y1, $x2, $y2);

                        if ($projection['status'] === 'valid') {
                            $wallRecoveries++;
                            Log::warning('AI OPENING WALL ID RECOVERED AFTER PROJECTION FAILURE', [
                                'map_id' => $map->id,
                                'candidate_index' => $candidateIndex,
                                'room_id' => $roomId,
                                'reported_wall_id' => $originalReportedWallId,
                                'recovered_wall_id' => $wallId,
                                'previous_rejection' => $reportedProjection['status'],
                            ]);
                        }
                    }

                    if ($projection['status'] !== 'valid') {
                        // Report the final checked segment and its actual failure, including
                        // an attempted same-room recovery, rather than stale values from the
                        // originally reported Wall ID.
                        $reject($projection['status']);
                        if (count($rejectedGeometryDetails) < 25) {
                            $rejectedGeometryDetails[] = [
                                'candidate_index' => (int) $candidateIndex,
                                'room_id' => $roomId,
                                'wall_id' => $wallId,
                                'reported_wall_id' => $originalReportedWallId,
                                'x' => round($rawX, 4),
                                'y' => round($rawY, 4),
                                'reason' => $projection['status'],
                                'distance' => is_finite((float) $projection['distance']) ? round((float) $projection['distance'], 4) : null,
                                'tolerance' => round((float) $projection['tolerance'], 4),
                            ];
                        }
                        Log::debug('AI OPENING CANDIDATE REJECTED BY WALL DISTANCE', [
                            'map_id' => $map->id,
                            'candidate_index' => $candidateIndex,
                            'room_id' => $roomId,
                            'wall_id' => $wallId,
                            'reason' => $reportedProjection['status'],
                            'distance' => $reportedProjection['distance'],
                            'tolerance' => $reportedProjection['tolerance'],
                        ]);
                        continue;
                    }
                }

                $x = $projection['x'];
                $y = $projection['y'];
                Log::debug('AI OPENING CANDIDATE PASSED WALL DISTANCE CHECK', [
                    'map_id' => $map->id,
                    'candidate_index' => $candidateIndex,
                    'wall_id' => $wallId,
                    'distance' => $projection['distance'],
                    'tolerance' => $projection['tolerance'],
                ]);

                // Validate that the selected wall is near an edge of
                // the associated room, rather than inside its interior.
                $left = $rx;
                $right = $rx + $rw;
                $top = $ry;
                $bottom = $ry + $rh;

                $edgeDistances = [
                    'left' => abs($x - $left),
                    'right' => abs($x - $right),
                    'top' => abs($y - $top),
                    'bottom' => abs($y - $bottom),
                ];

                asort($edgeDistances);
                $side = (string) array_key_first($edgeDistances);
                $edgeDistance = (float) reset($edgeDistances);

                // Allow small coordinate differences between room and wall.
                // Room rectangles and wall segments may have small alignment drift.
                // Allow a slightly wider tolerance, bounded to avoid accepting interior walls.
                $edgeTolerance = max(
                    1.5,
                    min(4.0, min($rw, $rh) * 0.22)
                );

                if ($edgeDistance > $edgeTolerance) {
                    Log::debug('AI opening rejected: wall not on room edge', [
                        'room_id' => $roomId,
                        'wall_id' => $wallId,
                        'x' => $x,
                        'y' => $y,
                        'edge_distance' => $edgeDistance,
                    ]);
                    $reject('wall_not_on_room_edge');
                    continue;
                }

                // Wall orientation must agree with the detected room edge.
                $isHorizontal = abs($dy) <= abs($dx);
                $isVertical = abs($dx) < abs($dy);

                if (
                    in_array($side, ['top', 'bottom'], true) &&
                    !$isHorizontal
                ) {
                    $reject('wall_orientation_mismatch');
                    continue;
                }

                if (
                    in_array($side, ['left', 'right'], true) &&
                    !$isVertical
                ) {
                    $reject('wall_orientation_mismatch');
                    continue;
                }

                // The point must also lie along the corresponding edge.
                $edgePadding = max(0.5, min(1.5, min($rw, $rh) * 0.08));

                if (
                    in_array($side, ['top', 'bottom'], true) &&
                    (
                        $x < $left - $edgePadding ||
                        $x > $right + $edgePadding
                    )
                ) {
                    $reject('outside_room_edge_range');
                    continue;
                }

                if (
                    in_array($side, ['left', 'right'], true) &&
                    (
                        $y < $top - $edgePadding ||
                        $y > $bottom + $edgePadding
                    )
                ) {
                    $reject('outside_room_edge_range');
                    continue;
                }

                $geometryValidCandidates++;

                $rawType = $candidate['type'] ?? null;
                $type = is_string($rawType)
                    ? strtolower(trim($rawType))
                    : 'door';

                if (!in_array($type, ['door', 'opening', 'gate'], true)) {
                    $type = 'door';
                }

                $rawSwing = $candidate['swing'] ?? null;
                $swing = is_string($rawSwing)
                    ? strtolower(trim($rawSwing))
                    : 'none';

                if (!in_array($swing, ['in', 'out', 'both', 'none'], true)) {
                    $swing = 'none';
                }

                $rawConfidence = $candidate['confidence'] ?? null;
                $confidence = is_numeric($rawConfidence)
                    ? max(0, min(0.95, (float) $rawConfidence))
                    : 0;

                // Confidence is capped below 1.00; geometry and visible-evidence
                // checks must both pass.
                if ($confidence < 0.45) {
                    $reject('low_confidence');
                    continue;
                }

                $rawWidth = $candidate['width'] ?? null;
                $width = is_numeric($rawWidth) ? (float) $rawWidth : 2.0;
                if (!is_finite($width)) {
                    $width = 2.0;
                }
                $width = max(0.5, min(12, $width));

                $rawHeight = $candidate['height'] ?? null;
                $height = is_numeric($rawHeight) ? (float) $rawHeight : 2.0;
                if (!is_finite($height)) {
                    $height = 2.0;
                }
                $height = max(0.5, min(12, $height));

                // Orient the marker along the wall.
                if ($isHorizontal) {
                    $height = min($height, 2.0);
                } else {
                    $width = min($width, 2.0);
                }

                $geometryValidOpenings[] = [
                    'room_id' => $roomId,
                    'floor' => is_string($room->floor) && trim($room->floor) !== '' ? trim($room->floor) : null,
                    'wall_id' => $wallId,
                    'x' => round(max(0, min(100, $x)), 4),
                    'y' => round(max(0, min(100, $y)), 4),
                    'width' => round($width, 4),
                    'height' => round($height, 4),
                    'type' => $type,
                    'side' => $side,
                    'swing' => $swing,
                    'confidence' => round($confidence, 2),
                    'reason' => is_string($candidate['reason'] ?? null)
                        ? trim($candidate['reason'])
                        : '',
                    'evidence_type' => is_string($candidate['evidence_type'] ?? null) ? $candidate['evidence_type'] : null,
                    'evidence_description' => is_string($candidate['evidence_description'] ?? null)
                        ? trim($candidate['evidence_description'])
                        : null,
                    'evidence_x' => is_numeric($candidate['evidence_x'] ?? null) ? round((float) $candidate['evidence_x'], 4) : null,
                    'evidence_y' => is_numeric($candidate['evidence_y'] ?? null) ? round((float) $candidate['evidence_y'], 4) : null,
                    // Compare the provider's evidence point with the final wall-projected
                    // marker coordinate, not the unprojected coordinate returned by AI.
                    'visual_evidence_status' => $this->openingVisualEvidenceStatus(array_merge(
                        $candidate,
                        ['x' => $x, 'y' => $y, 'type' => $type]
                    )),
                    '_source_crop_id' => $candidate['_crop_id'] ?? null,
                    'ai_batch_id' => $batchId,
                    'crop_id' => $candidate['_crop_id'] ?? 'unknown-area',
                ];
            }

            // Deduplicate only when candidates occupy substantially the same
            // physical opening; distinct nearby openings remain separate.
            $unique = [];

            foreach ($geometryValidOpenings as $opening) {
                $duplicateIndex = null;
                $duplicateReason = null;

                foreach ($unique as $index => $existing) {
                    $duplicateReason = $this->duplicateOpeningReason(
                        $opening,
                        $existing,
                        $wallSegments
                    );
                    if ($duplicateReason !== null) {
                        $duplicateIndex = $index;
                        break;
                    }
                }

                if ($duplicateIndex === null) {
                    $unique[] = $opening;
                    continue;
                }

                $reject($duplicateReason);
                if ($this->shouldPreferOpeningCandidate($opening, $unique[$duplicateIndex])) {
                    $unique[$duplicateIndex] = $opening;
                }
            }

            // Provider descriptions and confidence are not independent proof
            // that a symbol exists at the proposed point. Evidence metadata is
            // provider-reported only; never describe this as pixel verification.
            foreach ($unique as $index => $opening) {
                $reviewFlags = $this->openingReviewFlags(
                    $opening,
                    $unique,
                    $wallSegments
                );
                $unique[$index]['review_required'] = $reviewFlags !== [];
                $unique[$index]['review_flags'] = $reviewFlags;
                $unique[$index]['source'] = 'visual_ai_detection';
            }

            // Add Room–Wall geometry recommendations without calling them visual
            // detections. A recommendation close to an existing visual candidate
            // on the same Room/Wall is suppressed to avoid duplicate previews.
            $acceptedRoomWallRecommendations = [];
            foreach ($roomWallRecommendations as $recommendation) {
                $duplicateOfVisual = false;
                foreach ($unique as $visualCandidate) {
                    $visualRoomId = (int) ($visualCandidate['room_id'] ?? 0);
                    $recommendationRoomId = (int) ($recommendation['room_id'] ?? 0);
                    $visualWallId = (int) ($visualCandidate['wall_id'] ?? 0);
                    $recommendationWallId = (int) ($recommendation['wall_id'] ?? 0);
                    if ($visualRoomId !== $recommendationRoomId
                        || ($visualWallId > 0 && $recommendationWallId > 0 && $visualWallId !== $recommendationWallId)) {
                        continue;
                    }
                    if (hypot(
                        (float) $visualCandidate['x'] - (float) $recommendation['x'],
                        (float) $visualCandidate['y'] - (float) $recommendation['y']
                    ) <= 1.5) {
                        $duplicateOfVisual = true;
                        break;
                    }
                }
                if (!$duplicateOfVisual) {
                    $recommendation['ai_batch_id'] = $batchId;
                    $recommendation['crop_id'] = 'room-wall-geometry';
                    $acceptedRoomWallRecommendations[] = $recommendation;
                }
            }

            $responseOpenings = array_values(array_merge($unique, $acceptedRoomWallRecommendations));
            $rawOpeningCount = count($rawOpenings);
            $validatedOpeningCount = $geometryValidCandidates;
            $deduplicatedOpeningCount = count($unique);
            $reviewRequiredCount = count(array_filter(
                $responseOpenings,
                static fn (array $opening): bool => ($opening['review_required'] ?? false) === true
            ));
            $localizedEvidenceCount = count(array_filter(
                $unique,
                static fn (array $opening): bool => ($opening['visual_evidence_status'] ?? null) === 'provider_reported_localized'
            ));
            // Provider-localized evidence is still not pixel verification.
            // Until a pixel-level verifier exists, all candidates remain unverified.
            $unverifiedCount = count($responseOpenings);
            $duplicateMergedCount = $rejected['duplicate_same_wall'] + $rejected['duplicate_cross_wall'];
            $selectedPartialGroq = in_array($groqCoverage['status'], ['partial', 'failed', 'unavailable'], true)
                || str_contains((string) $providerUsed, ':partial');
            $coverageNotes = $extractCoverageNotes($data['coverage_notes'] ?? []);
            $coverageNotes = array_values(array_unique(array_merge($areaPreparationNotes, $groqFailureNotes, $coverageNotes)));
            $coverageWarnings = [];
            $suspiciouslySparse = $validatedOpeningCount < $minimumExpected;

            if ($selectedPartialGroq) {
                $coverageWarnings[] = 'Groq tidak menyelesaikan semua crop; cakupan Groq parsial. Gemini fallback: ' . $geminiCoverage['status'] . ' pada gambar penuh.';
            }

            if ($suspiciouslySparse) {
                $coverageWarnings[] = 'Jumlah kandidat lolos validasi (' . $validatedOpeningCount . ') di bawah ambang pemeriksaan (' . $minimumExpected . '); kelengkapan deteksi belum dapat dipastikan.';
            }

            foreach ($coverageNotes as $coverageNote) {
                $coverageWarnings[] = $coverageNote;
            }

            $providerScanComplete = !$selectedPartialGroq && $coverageNotes === [];
            $coverageStatus = $selectedPartialGroq
                ? 'partial_provider_scan'
                : ($suspiciouslySparse
                    ? 'suspiciously_sparse_result'
                    : ($coverageNotes !== [] ? 'provider_reported_gaps' : 'provider_scan_complete'));

            $coverage = [
                'status' => $coverageStatus,
                'provider_scan_complete' => $providerScanComplete,
                'detection_completeness' => $suspiciouslySparse
                    ? 'suspiciously_sparse'
                    : 'requires_visual_review',
                'provider' => $providerUsed,
                'minimum_expected_for_review' => $minimumExpected,
                'rooms_requiring_door' => $roomsRequiringDoorCount,
                'raw_candidates' => $rawOpeningCount,
                'validated_candidates' => $validatedOpeningCount,
                'visual_candidates' => count($unique),
                'room_wall_recommendations' => count($acceptedRoomWallRecommendations),
                'provider_localized_evidence_candidates' => $localizedEvidenceCount,
                'pixel_verified_candidates' => 0,
                'unverified_candidates' => $unverifiedCount,
                'duplicate_candidates_merged' => $duplicateMergedCount,
                'review_required_candidates' => $reviewRequiredCount,
                'normalization' => [
                    'raw' => $identifierNormalization['diagnostics']['raw_candidates_before_normalization'],
                    'normalized' => $identifierNormalization['diagnostics']['normalized_candidates'],
                    'failed' => $identifierNormalization['diagnostics']['normalization_failed_candidates'],
                    'room_id_missing_before' => $identifierNormalization['diagnostics']['room_id_missing_before_normalization'],
                    'room_id_missing_after' => $identifierNormalization['diagnostics']['room_id_missing_after_normalization'],
                    'wall_id_missing_before' => $identifierNormalization['diagnostics']['wall_id_missing_before_normalization'],
                    'wall_id_missing_after' => $identifierNormalization['diagnostics']['wall_id_missing_after_normalization'],
                ],
                'geometry_rejected_candidates' => array_sum(array_intersect_key($rejected, array_flip([
                    'projection_outside_wall', 'candidate_too_far_from_wall', 'wall_not_on_room_edge',
                    'wall_orientation_mismatch', 'outside_room_edge_range', 'invalid_room_geometry',
                    'invalid_wall_geometry', 'invalid_coordinates',
                ]))),
                'areas' => [
                    'planned' => $groqCoverage['planned_areas'] ?? 0,
                    'completed' => $groqCoverage['completed_areas'] ?? 0,
                    'failed' => $groqCoverage['failed_areas'] ?? 0,
                    'unattempted' => $groqCoverage['unattempted_areas'] ?? 0,
                ],
                'suspiciously_sparse' => $suspiciouslySparse,
                'groq' => $groqCoverage,
                'gemini' => $geminiCoverage,
                'notes' => $coverageWarnings,
            ];

            $diagnostics = [
                'raw_candidates' => $rawOpeningCount,
                'raw_candidates_before_normalization' => $identifierNormalization['diagnostics']['raw_candidates_before_normalization'],
                'normalized_candidates' => $identifierNormalization['diagnostics']['normalized_candidates'],
                'normalization_failed_candidates' => $identifierNormalization['diagnostics']['normalization_failed_candidates'],
                'room_id_missing_before_normalization' => $identifierNormalization['diagnostics']['room_id_missing_before_normalization'],
                'room_id_missing_after_normalization' => $identifierNormalization['diagnostics']['room_id_missing_after_normalization'],
                'wall_id_missing_before_normalization' => $identifierNormalization['diagnostics']['wall_id_missing_before_normalization'],
                'wall_id_missing_after_normalization' => $identifierNormalization['diagnostics']['wall_id_missing_after_normalization'],
                'room_ids_recovered' => $identifierNormalization['diagnostics']['room_ids_recovered'],
                'wall_ids_recovered' => $identifierNormalization['diagnostics']['wall_ids_recovered'],
                'wall_ids_recovered_after_geometry' => $wallRecoveries,
                'rejected_geometry_details' => $rejectedGeometryDetails,
                'processed_candidates' => $processedCandidates,
                'geometry_valid_candidates' => $validatedOpeningCount,
                'geometry_rejected_candidates' => array_sum(array_intersect_key($rejected, array_flip([
                    'projection_outside_wall', 'candidate_too_far_from_wall', 'wall_not_on_room_edge',
                    'wall_orientation_mismatch', 'outside_room_edge_range', 'invalid_room_geometry',
                    'invalid_wall_geometry', 'invalid_coordinates',
                ]))),
                'geometry_rejected_by_reason' => array_intersect_key($rejected, array_flip([
                    'projection_outside_wall', 'candidate_too_far_from_wall', 'wall_not_on_room_edge',
                    'wall_orientation_mismatch', 'outside_room_edge_range', 'invalid_room_geometry',
                    'invalid_wall_geometry', 'invalid_coordinates',
                ])),
                'deduplicated_candidates' => $deduplicatedOpeningCount,
                'room_wall_recommendations_generated' => count($roomWallRecommendations),
                'room_wall_recommendations_merged' => count($acceptedRoomWallRecommendations),
                'visual_final_candidates' => count($unique),
                'final_candidates' => count($responseOpenings),
                'review_required_candidates' => $reviewRequiredCount,
                'provider_localized_evidence_candidates' => $localizedEvidenceCount,
                'pixel_verified_candidates' => 0,
                'unverified_candidates' => $unverifiedCount,
                'duplicate_candidates_merged' => $duplicateMergedCount,
                'planned_areas' => $groqCoverage['planned_areas'] ?? 0,
                'completed_areas' => $groqCoverage['completed_areas'] ?? 0,
                'failed_areas' => $groqCoverage['failed_areas'] ?? 0,
                'unattempted_areas' => $groqCoverage['unattempted_areas'] ?? 0,
                'rejected' => $rejected,
            ];

            foreach ($responseOpenings as &$opening) {
                unset($opening['_source_crop_id']);
            }
            unset($opening);

            Log::info('AI OPENING DETECTION COUNT', [
                'map_id' => $map->id,
                'batch_id' => $batchId,
                'raw_count' => $rawOpeningCount,
                'geometry_valid_count' => $validatedOpeningCount,
                'final_count' => count($responseOpenings),
                'visual_candidate_count' => count($unique),
                'room_wall_recommendation_count' => count($acceptedRoomWallRecommendations),
                'coverage_status' => $coverage['status'],
                'coverage' => $coverage,
                'diagnostics' => $diagnostics,
                'geometry_recommendation_diagnostics' => $roomWallRecommendationDiagnostics,
            ]);

            $resultMessage = count($unique) . ' kandidat visual + ' . count($acceptedRoomWallRecommendations) . ' saran posisi Room–Wall. ' . (
                $coverageWarnings !== []
                    ? implode(' ', $coverageWarnings)
                    : 'Pemindaian provider selesai; tetap periksa hasil visual sebelum menerapkan.'
            );

            return response()->json([
                'success' => true,
                'message' => $resultMessage,
                'batch_id' => $batchId,
                'opening_count' => count($responseOpenings),
                'openings' => $responseOpenings,
                'coverage' => $coverage,
                'diagnostics' => $diagnostics,
                'geometry_recommendation_diagnostics' => $roomWallRecommendationDiagnostics,
            ]);
        } catch (\Throwable $e) {
            $safeMessage = $this->sanitizeProviderErrorMessage($e->getMessage());
            Log::error('AI OPENING ANALYSIS ERROR', [
                'map_id' => $map->id,
                'message' => $safeMessage,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menganalisis opening: '.$safeMessage,
            ], 500);
        }
    }

    /**
     * Build deterministic, overlapping crops from the entire source image.
     * Wall and room subsets are selected by geometric intersection so regions
     * are planned independently of any AI predictions.
     *
     * @return array{areas:array,planned_count:int,failed:array,grid:array}
     */
    private function buildOpeningAnalysisAreas(string $imageContents, string $imageMime, array $walls, array $rooms): array
    {
        $source = @imagecreatefromstring($imageContents);
        if ($source === false) {
            $wallRecords = array_map(static fn (array $wall): string => implode('|', [
                (int) $wall['id'], $wall['room_id'] ?? '-',
                round((float) $wall['x1'], 3), round((float) $wall['y1'], 3),
                round((float) $wall['x2'], 3), round((float) $wall['y2'], 3),
            ]), $walls);
            $roomRecords = array_map(static fn (array $room): string => implode('|', [
                (int) $room['id'], mb_substr((string) ($room['name'] ?: $room['code']), 0, 18),
                round((float) $room['x'], 3), round((float) $room['y'], 3),
                round((float) $room['w'], 3), round((float) $room['h'], 3),
            ]), $rooms);

            return [
                'areas' => [[
                    'crop_id' => 'full-image-uncropped',
                    'source_width' => 100,
                    'source_height' => 100,
                    'x' => 0,
                    'y' => 0,
                    'width' => 100,
                    'height' => 100,
                    'left_pct' => 0.0,
                    'top_pct' => 0.0,
                    'width_pct' => 100.0,
                    'height_pct' => 100.0,
                    'image_base64' => base64_encode($imageContents),
                    'mime_type' => $imageMime,
                    'wall_records' => $wallRecords,
                    'room_records' => $roomRecords,
                ]],
                'planned_count' => 1,
                'failed' => [],
                'notes' => ['Pemotongan crop tidak tersedia; provider menerima gambar penuh tanpa transformasi crop.'],
                'grid' => ['columns' => 1, 'rows' => 1, 'overlap_x_percent' => 0, 'overlap_y_percent' => 0],
            ];
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        // High-resolution school plans are split into smaller overlapping tiles
        // so tiny room-door symbols receive more visual area per AI request.
        // Medium images retain the previous six-tile coverage; small images stay whole.
        if ($sourceWidth >= 1000 && $sourceHeight >= 650) {
            $columns = 4;
            $rows = 3;
            $marginX = 0.025;
            $marginY = 0.035;
        } elseif ($sourceWidth >= 640 && $sourceHeight >= 360) {
            $columns = 3;
            $rows = 2;
            $marginX = 0.035;
            $marginY = 0.045;
        } else {
            $columns = 1;
            $rows = 1;
            $marginX = 0.0;
            $marginY = 0.0;
        }
        $plannedCount = $columns * $rows;
        $areas = [];
        $failed = [];

        for ($row = 0; $row < $rows; $row++) {
            for ($column = 0; $column < $columns; $column++) {
                $cropId = sprintf('r%d-c%d', $row + 1, $column + 1);
                $coreLeft = $column / $columns;
                $coreRight = ($column + 1) / $columns;
                $coreTop = $row / $rows;
                $coreBottom = ($row + 1) / $rows;
                $left = max(0.0, $coreLeft - $marginX);
                $right = min(1.0, $coreRight + $marginX);
                $top = max(0.0, $coreTop - $marginY);
                $bottom = min(1.0, $coreBottom + $marginY);
                $x = (int) floor($left * $sourceWidth);
                $y = (int) floor($top * $sourceHeight);
                $rightPx = min($sourceWidth, (int) ceil($right * $sourceWidth));
                $bottomPx = min($sourceHeight, (int) ceil($bottom * $sourceHeight));
                $width = max(1, $rightPx - $x);
                $height = max(1, $bottomPx - $y);
                $crop = @imagecrop($source, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);

                if ($crop === false) {
                    $failed[] = ['crop_id' => $cropId, 'reason' => 'imagecrop gagal'];
                    continue;
                }

                // Enlarge sub-600px crops before encoding so very small door
                // leaves/swing arcs are easier for the vision model to inspect.
                // Coordinate mapping remains based on the original crop rectangle.
                if ($width < 600 || $height < 450) {
                    $scale = min(2.0, max(1.0, 600 / max(1, min($width, $height))));
                    $upscaledWidth = max($width, (int) round($width * $scale));
                    $upscaledHeight = max($height, (int) round($height * $scale));
                    $upscaled = imagecreatetruecolor($upscaledWidth, $upscaledHeight);
                    imagecopyresampled(
                        $upscaled,
                        $crop,
                        0,
                        0,
                        0,
                        0,
                        $upscaledWidth,
                        $upscaledHeight,
                        $width,
                        $height
                    );
                    imagedestroy($crop);
                    $crop = $upscaled;
                }

                ob_start();
                $encoded = imagejpeg($crop, null, 92);
                $jpeg = ob_get_clean();
                imagedestroy($crop);
                if (!$encoded || !is_string($jpeg) || $jpeg === '') {
                    $failed[] = ['crop_id' => $cropId, 'reason' => 'encoding crop JPEG gagal'];
                    continue;
                }

                $area = [
                    'crop_id' => $cropId,
                    'source_width' => $sourceWidth,
                    'source_height' => $sourceHeight,
                    'x' => $x,
                    'y' => $y,
                    'width' => $width,
                    'height' => $height,
                    'left_pct' => ($x / $sourceWidth) * 100,
                    'top_pct' => ($y / $sourceHeight) * 100,
                    'width_pct' => ($width / $sourceWidth) * 100,
                    'height_pct' => ($height / $sourceHeight) * 100,
                    'image_base64' => base64_encode($jpeg),
                    'mime_type' => 'image/jpeg',
                    'wall_records' => [],
                    'room_records' => [],
                ];

                foreach ($walls as $wall) {
                    $wallMinX = min((float) $wall['x1'], (float) $wall['x2']);
                    $wallMaxX = max((float) $wall['x1'], (float) $wall['x2']);
                    $wallMinY = min((float) $wall['y1'], (float) $wall['y2']);
                    $wallMaxY = max((float) $wall['y1'], (float) $wall['y2']);
                    if (
                        $wallMaxX < $area['left_pct'] || $wallMinX > $area['left_pct'] + $area['width_pct'] ||
                        $wallMaxY < $area['top_pct'] || $wallMinY > $area['top_pct'] + $area['height_pct']
                    ) {
                        continue;
                    }

                    $local = static fn (float $coordinate, float $origin, float $extent): float =>
                        round((($coordinate - $origin) / $extent) * 100, 3);
                    $area['wall_records'][] = implode('|', [
                        (int) $wall['id'], $wall['room_id'] ?? '-',
                        $local((float) $wall['x1'], $area['left_pct'], $area['width_pct']),
                        $local((float) $wall['y1'], $area['top_pct'], $area['height_pct']),
                        $local((float) $wall['x2'], $area['left_pct'], $area['width_pct']),
                        $local((float) $wall['y2'], $area['top_pct'], $area['height_pct']),
                    ]);
                }

                foreach ($rooms as $room) {
                    $roomX = (float) $room['x'];
                    $roomY = (float) $room['y'];
                    $roomW = (float) $room['w'];
                    $roomH = (float) $room['h'];
                    if (
                        $roomX + $roomW < $area['left_pct'] || $roomX > $area['left_pct'] + $area['width_pct'] ||
                        $roomY + $roomH < $area['top_pct'] || $roomY > $area['top_pct'] + $area['height_pct']
                    ) {
                        continue;
                    }

                    $roomLocalX = (($roomX - $area['left_pct']) / $area['width_pct']) * 100;
                    $roomLocalY = (($roomY - $area['top_pct']) / $area['height_pct']) * 100;
                    $roomLocalW = ($roomW / $area['width_pct']) * 100;
                    $roomLocalH = ($roomH / $area['height_pct']) * 100;
                    $area['room_records'][] = implode('|', [
                        (int) $room['id'], mb_substr((string) ($room['name'] ?: $room['code']), 0, 18),
                        round($roomLocalX, 3), round($roomLocalY, 3),
                        round($roomLocalW, 3), round($roomLocalH, 3),
                    ]);
                }

                if ($area['wall_records'] === []) {
                    $failed[] = ['crop_id' => $cropId, 'reason' => 'tidak ada wall tersimpan pada area ini'];
                } else {
                    $areas[] = $area;
                }
            }
        }

        imagedestroy($source);

        return [
            'areas' => $areas,
            'planned_count' => $plannedCount,
            'failed' => $failed,
            'notes' => [],
            'grid' => ['columns' => $columns, 'rows' => $rows, 'overlap_x_percent' => $marginX * 200, 'overlap_y_percent' => $marginY * 200],
        ];
    }

    /** Convert crop-local centers, evidence points, and marker dimensions to original-map percentages. */
    private function mapOpeningFromCrop(array $opening, array $area): array
    {
        if (!isset($opening['x'], $opening['y']) || !is_numeric($opening['x']) || !is_numeric($opening['y'])) {
            $opening['_invalid_crop_coordinates'] = true;
            return $opening;
        }

        $localX = (float) $opening['x'];
        $localY = (float) $opening['y'];
        if ($localX < 0 || $localX > 100 || $localY < 0 || $localY > 100) {
            $opening['_invalid_crop_coordinates'] = true;
            return $opening;
        }

        $opening['x'] = $area['left_pct'] + ($localX / 100 * $area['width_pct']);
        $opening['y'] = $area['top_pct'] + ($localY / 100 * $area['height_pct']);
        if (isset($opening['width']) && is_numeric($opening['width'])) {
            $opening['width'] = (float) $opening['width'] / 100 * $area['width_pct'];
        }
        if (isset($opening['height']) && is_numeric($opening['height'])) {
            $opening['height'] = (float) $opening['height'] / 100 * $area['height_pct'];
        }
        if (isset($opening['evidence_x'], $opening['evidence_y']) && is_numeric($opening['evidence_x']) && is_numeric($opening['evidence_y'])) {
            $opening['evidence_x'] = $area['left_pct'] + ((float) $opening['evidence_x'] / 100 * $area['width_pct']);
            $opening['evidence_y'] = $area['top_pct'] + ((float) $opening['evidence_y'] / 100 * $area['height_pct']);
        }

        return $opening;
    }

    /** Check that provider-reported evidence is localized and specific; this is not pixel-level verification. */
    private function openingVisualEvidenceStatus(array $candidate): string
    {
        $allowedTypes = ['door_leaf', 'swing_arc', 'frame', 'wall_gap', 'gate_mark', 'other'];
        $type = is_string($candidate['evidence_type'] ?? null) ? $candidate['evidence_type'] : '';
        $description = is_string($candidate['evidence_description'] ?? null)
            ? trim($candidate['evidence_description'])
            : '';
        $reason = is_string($candidate['reason'] ?? null) ? trim($candidate['reason']) : '';
        $genericDescription = preg_match(
            '/^(?:a\s+)?(?:visible\s+)?(?:door|opening|gate)(?:\s+(?:leaf|symbol|mark))?(?:\s+and\s+(?:a\s+)?swing\s+arc)?[.!]?$/i',
            $description
        ) === 1 || preg_match('/^(?:a\s+)?visible\s+door\s+leaf\s+symbol\s+and\s+swing\s+arc[.!]?$/i', $description) === 1;
        $shapePattern = '/\b(curved|arc|hinge|frame|gap|stroke|bars?|leaf|leaves|rectangular|parallel|break|pair|double|slanted|vertical|horizontal|outline|posts?|panels?|rails?|slats?|crossbar|pivot)\b/i';
        $describesShape = preg_match($shapePattern, $description) === 1;
        $reasonDescribesShape = preg_match($shapePattern, $reason) === 1;
        $openingType = is_string($candidate['type'] ?? null) ? strtolower($candidate['type']) : 'door';
        $evidenceTypeMismatch = ($openingType === 'gate' && in_array($type, ['door_leaf', 'swing_arc'], true))
            || ($openingType === 'door' && $type === 'gate_mark');
        if (
            !in_array($type, $allowedTypes, true) || mb_strlen($description, 'UTF-8') < 20 ||
            $genericDescription || !$describesShape || !$reasonDescribesShape || $evidenceTypeMismatch
        ) {
            return 'missing_or_generic';
        }

        if (!isset($candidate['evidence_x'], $candidate['evidence_y']) ||
            !is_numeric($candidate['evidence_x']) || !is_numeric($candidate['evidence_y']) ||
            !is_numeric($candidate['x'] ?? null) || !is_numeric($candidate['y'] ?? null)) {
            return 'evidence_point_missing';
        }

        $evidenceX = (float) $candidate['evidence_x'];
        $evidenceY = (float) $candidate['evidence_y'];
        if ($evidenceX < 0 || $evidenceX > 100 || $evidenceY < 0 || $evidenceY > 100) {
            return 'evidence_point_out_of_bounds';
        }

        return hypot(
            $evidenceX - (float) $candidate['x'],
            $evidenceY - (float) $candidate['y']
        ) <= 1.5 ? 'provider_reported_localized' : 'evidence_point_not_localized';
    }

    /** Build a credential-safe, allowlisted context for provider HTTP failures. */
    /**
     * Resolve only omitted/null IDs from the model's original-image coordinates.
     * Ambiguous matches remain unresolved and the normal A1-A3 checks still run.
     */
    private function normalizeOpeningCandidateIdentifiers(array $candidates, array $rooms, array $walls): array
    {
        $diagnostics = [
            'raw_candidates_before_normalization' => count($candidates),
            'normalized_candidates' => 0,
            'normalization_failed_candidates' => 0,
            'room_id_missing_before_normalization' => 0,
            'room_id_missing_after_normalization' => 0,
            'wall_id_missing_before_normalization' => 0,
            'wall_id_missing_after_normalization' => 0,
            'room_ids_recovered' => 0,
            'wall_ids_recovered' => 0,
        ];

        foreach ($candidates as $index => $candidate) {
            if (!is_array($candidate)) continue;
            $roomWasMissing = !isset($candidate['room_id']) || !is_numeric($candidate['room_id']);
            $wallWasMissing = !isset($candidate['wall_id']) || !is_numeric($candidate['wall_id']);
            $diagnostics['room_id_missing_before_normalization'] += (int) $roomWasMissing;
            $diagnostics['wall_id_missing_before_normalization'] += (int) $wallWasMissing;
            $errors = [];

            if (isset($candidate['room_id']) && is_numeric($candidate['room_id'])) {
                $candidate['room_id'] = (int) $candidate['room_id'];
            }
            if (isset($candidate['wall_id']) && is_numeric($candidate['wall_id'])) {
                $candidate['wall_id'] = (int) $candidate['wall_id'];
            }

            $x = $candidate['x'] ?? null;
            $y = $candidate['y'] ?? null;
            if (is_numeric($x) && is_numeric($y) && is_finite((float) $x) && is_finite((float) $y)) {
                $x = (float) $x;
                $y = (float) $y;
                if ($roomWasMissing) {
                    $matches = $this->roomsMatchingOpeningPoint($x, $y, $rooms, $walls, $candidate['wall_id'] ?? null);
                    if (count($matches) === 1) {
                        $candidate['room_id'] = (int) $matches[0]['id'];
                        $diagnostics['room_ids_recovered']++;
                    } else {
                        $errors[] = $matches === [] ? 'no_room_geometry_match' : 'ambiguous_room_geometry_match';
                    }
                }

                if ($wallWasMissing && isset($candidate['room_id'])) {
                    $matchingWalls = $this->wallsMatchingOpeningPoint($x, $y, (int) $candidate['room_id'], $rooms, $walls);
                    if (count($matchingWalls) === 1) {
                        $candidate['wall_id'] = (int) $matchingWalls[0]['id'];
                        $diagnostics['wall_ids_recovered']++;
                    } else {
                        $errors[] = $matchingWalls === [] ? 'no_wall_geometry_match' : 'ambiguous_wall_geometry_match';
                    }
                }
            } elseif ($roomWasMissing) {
                $errors[] = 'no_room_geometry_match';
            } elseif ($wallWasMissing && isset($candidate['room_id'])) {
                $errors[] = 'no_wall_geometry_match';
            }

            $candidate['_normalization_errors'] = array_values(array_unique($errors));
            $diagnostics['room_id_missing_after_normalization'] += (int) (!isset($candidate['room_id']) || !is_numeric($candidate['room_id']));
            $diagnostics['wall_id_missing_after_normalization'] += (int) (!isset($candidate['wall_id']) || !is_numeric($candidate['wall_id']));
            if (isset($candidate['room_id'], $candidate['wall_id']) && is_numeric($candidate['room_id']) && is_numeric($candidate['wall_id'])) $diagnostics['normalized_candidates']++;
            if ($errors !== []) $diagnostics['normalization_failed_candidates']++;
            $candidates[$index] = $candidate;
        }

        return ['candidates' => $candidates, 'diagnostics' => $diagnostics];
    }

    private function openingIdentifierPresenceCounts(array $candidates): array
    {
        $counts = ['room_id_present' => 0, 'room_id_missing_or_null' => 0, 'wall_id_present' => 0, 'wall_id_missing_or_null' => 0];
        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) continue;
            $counts[isset($candidate['room_id']) && is_numeric($candidate['room_id']) ? 'room_id_present' : 'room_id_missing_or_null']++;
            $counts[isset($candidate['wall_id']) && is_numeric($candidate['wall_id']) ? 'wall_id_present' : 'wall_id_missing_or_null']++;
        }
        return $counts;
    }

    private function roomsMatchingOpeningPoint(float $x, float $y, array $rooms, array $walls, mixed $wallId = null): array
    {
        $matches = [];
        foreach ($rooms as $room) {
            if (!isset($room['id'], $room['x'], $room['y'], $room['w'], $room['h'])) continue;
            $rx = (float) $room['x']; $ry = (float) $room['y'];
            $rw = (float) $room['w']; $rh = (float) $room['h'];
            if ($rw <= 0 || $rh <= 0) continue;
            $contained = $x >= $rx && $x <= $rx + $rw && $y >= $ry && $y <= $ry + $rh;
            $edgeTol = max(1.5, min(4.0, min($rw, $rh) * 0.22));
            $padding = max(0.5, min(1.5, min($rw, $rh) * 0.08));
            $onEdge = min(abs($x - $rx), abs($x - ($rx + $rw)), abs($y - $ry), abs($y - ($ry + $rh))) <= $edgeTol
                && $x >= $rx - $padding && $x <= $rx + $rw + $padding
                && $y >= $ry - $padding && $y <= $ry + $rh + $padding;
            if ($contained || $onEdge) $matches[] = $room;
        }

        // When the provider omitted room_id, a supplied wall's persisted
        // room_id can resolve overlapping floor geometries without using Y.
        if ($wallId !== null && is_numeric($wallId)) {
            foreach ($walls as $wall) {
                if ((int) $wall['id'] !== (int) $wallId || !isset($wall['room_id'])) continue;
                $associatedRoomId = (int) $wall['room_id'];
                $associated = array_values(array_filter(
                    $matches,
                    static fn (array $room): bool => (int) $room['id'] === $associatedRoomId
                ));
                if (count($associated) === 1) return $associated;
                break;
            }
        }

        return $matches;
    }

    /**
     * Find a single persisted wall segment on this Room edge when the AI's
     * supplied wall ID is missing, wrong, or does not cover the reported point.
     * Room-owned segments from another Room are never considered. Unowned
     * building/corridor segments may be used only when they lie tightly on this
     * Room's edge and uniquely cover the candidate point. Geometry is never extended.
     */
    private function findUniqueOpeningWallForRoom(
        float $x,
        float $y,
        int $roomId,
        array $rooms,
        array $walls,
        ?int $excludeWallId = null
    ): ?array {
        $room = null;
        foreach ($rooms as $item) {
            if ((int) ($item['id'] ?? 0) === $roomId) {
                $room = $item;
                break;
            }
        }

        if ($room === null || !isset($room['x'], $room['y'], $room['w'], $room['h'])) {
            return null;
        }

        $rx = (float) $room['x'];
        $ry = (float) $room['y'];
        $rw = (float) $room['w'];
        $rh = (float) $room['h'];
        if ($rw <= 0 || $rh <= 0) {
            return null;
        }

        $roomOwnedEdgeTolerance = max(1.5, min(4.0, min($rw, $rh) * 0.22));
        $matches = [];

        foreach ($walls as $wall) {
            if (!isset($wall['id'])) {
                continue;
            }
            $wallRoomId = isset($wall['room_id']) && is_numeric($wall['room_id'])
                ? (int) $wall['room_id']
                : null;
            // A wall owned by another Room cannot be reassigned to this Room.
            if ($wallRoomId !== null && $wallRoomId !== $roomId) {
                continue;
            }
            $wallId = (int) $wall['id'];
            if ($wallId === $excludeWallId) {
                continue;
            }

            $x1 = (float) ($wall['x1'] ?? 0);
            $y1 = (float) ($wall['y1'] ?? 0);
            $x2 = (float) ($wall['x2'] ?? 0);
            $y2 = (float) ($wall['y2'] ?? 0);
            $projection = $this->projectOpeningCenterToWall($x, $y, $x1, $y1, $x2, $y2);
            if ($projection['status'] !== 'valid') {
                continue;
            }

            $px = $projection['x'];
            $py = $projection['y'];
            $edgeDistances = [
                'left' => abs($px - $rx),
                'right' => abs($px - ($rx + $rw)),
                'top' => abs($py - $ry),
                'bottom' => abs($py - ($ry + $rh)),
            ];
            asort($edgeDistances);
            $side = (string) array_key_first($edgeDistances);
            $edgeDistance = (float) reset($edgeDistances);
            // Unowned building/corridor walls are accepted only when they nearly
            // coincide with the Room boundary; this prevents nearby hallway lines
            // from being attached to an unrelated Room.
            $edgeTolerance = $wallRoomId === null
                ? min(1.75, $roomOwnedEdgeTolerance)
                : $roomOwnedEdgeTolerance;
            if ($edgeDistance > $edgeTolerance) {
                continue;
            }

            $horizontal = abs($y2 - $y1) <= abs($x2 - $x1);
            if (in_array($side, ['top', 'bottom'], true) !== $horizontal) {
                continue;
            }

            $matches[] = [
                ...$wall,
                '_projection' => $projection,
                '_side' => $side,
                '_score' => $projection['distance'] + ($edgeDistance * 0.25),
            ];
        }

        // Ambiguous geometry stays rejected for manual review; do not guess.
        return count($matches) === 1 ? $matches[0] : null;
    }

    private function wallsMatchingOpeningPoint(float $x, float $y, int $roomId, array $rooms, array $walls): array
    {
        $room = null;
        foreach ($rooms as $item) if ((int) $item['id'] === $roomId) { $room = $item; break; }
        if ($room === null) return [];
        $matches = [];
        foreach ($walls as $wall) {
            if (isset($wall['room_id']) && $wall['room_id'] !== null && (int) $wall['room_id'] !== $roomId) continue;
            $projection = $this->projectOpeningCenterToWall($x, $y, (float) $wall['x1'], (float) $wall['y1'], (float) $wall['x2'], (float) $wall['y2']);
            if ($projection['status'] !== 'valid') continue;
            $rx = (float) $room['x']; $ry = (float) $room['y']; $rw = (float) $room['w']; $rh = (float) $room['h'];
            $px = $projection['x']; $py = $projection['y'];
            $edgeTol = max(1.5, min(4.0, min($rw, $rh) * 0.22));
            $horizontal = abs((float) $wall['y2'] - (float) $wall['y1']) <= abs((float) $wall['x2'] - (float) $wall['x1']);
            $edgeDistance = $horizontal ? min(abs($py - $ry), abs($py - ($ry + $rh))) : min(abs($px - $rx), abs($px - ($rx + $rw)));
            if ($edgeDistance <= $edgeTol) $matches[] = $wall;
        }
        return $matches;
    }

    /** Classify quota responses without changing retry/pacing policy for transient 429s. */
    private function groqQuotaClassification(Response $response): array
    {
        $message = (string) ($response->json('error.message') ?? $response->body());
        $classification = preg_match('/tokens per day|\bTPD\b/i', $message)
            ? 'daily_token_quota_exhausted'
            : (preg_match('/output tokens per minute|\bOTPM\b/i', $message)
                ? 'otpm_limit'
                : (preg_match('/input tokens per minute|\bITPM\b/i', $message) ? 'itpm_limit' : 'temporary_rate_limit'));
        preg_match('/Limit\s+(\d+),\s*Used\s+(\d+),\s*Requested\s+(\d+)/i', $message, $quota);
        $quotaHeaders = [];
        foreach (['x-ratelimit-limit-requests', 'x-ratelimit-remaining-requests', 'x-ratelimit-reset-requests', 'x-ratelimit-limit-tokens', 'x-ratelimit-remaining-tokens', 'x-ratelimit-reset-tokens'] as $header) {
            $value = $response->header($header);
            if (is_string($value) && preg_match('/^[0-9.]+(?:ms|s|m)?$/i', trim($value))) $quotaHeaders[$header] = trim($value);
        }
        return [
            'classification' => $classification,
            'quota_limit' => isset($quota[1]) ? (int) $quota[1] : null,
            'quota_used' => isset($quota[2]) ? (int) $quota[2] : null,
            'quota_requested' => isset($quota[3]) ? (int) $quota[3] : null,
            'retry_after' => $this->sanitizeProviderHeader($response->header('Retry-After')),
            'quota_headers' => $quotaHeaders,
        ];
    }

    private function providerResponseLogContext(Response $response, ?int $durationMs): array
    {
        $error = $response->json('error');
        $message = is_array($error)
            ? ($error['message'] ?? $response->json('message'))
            : (is_string($error) ? $error : $response->json('message'));
        $requestId = null;

        foreach (['x-request-id', 'x-groq-request-id', 'x-goog-request-id', 'request-id', 'x-correlation-id'] as $header) {
            $value = $response->header($header);
            if (is_string($value) && trim($value) !== '') {
                $requestId = $this->sanitizeProviderIdentifier($value);
                break;
            }
        }

        return [
            'http_status' => $response->status(),
            'provider_error_code' => $this->sanitizeProviderIdentifier(
                is_array($error) ? ($error['code'] ?? null) : null
            ),
            'provider_error_type' => $this->sanitizeProviderIdentifier(
                is_array($error) ? ($error['type'] ?? null) : null
            ),
            'retry_after' => $this->sanitizeProviderHeader($response->header('Retry-After')),
            'provider_request_id' => $requestId,
            'error_message' => $this->sanitizeProviderErrorMessage($message),
            'request_duration_ms' => $durationMs,
            'input_tokens' => $this->nullableNumeric($response->json('usage.prompt_tokens') ?? $response->json('usageMetadata.promptTokenCount')),
            'output_tokens' => $this->nullableNumeric($response->json('usage.completion_tokens') ?? $response->json('usageMetadata.candidatesTokenCount')),
        ];
    }

    private function nullableNumeric(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    /** Parse Groq reset header values such as 750ms, 1s, or 1m. */
    private function providerResetMilliseconds(mixed $value): ?int
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*ms$/i', $value, $match)) {
            return max(0, (int) ceil((float) $match[1]));
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*s$/i', $value, $match)) {
            return max(0, (int) ceil((float) $match[1] * 1000));
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*m$/i', $value, $match)) {
            return max(0, (int) ceil((float) $match[1] * 60000));
        }

        return null;
    }

    /** Build a credential-safe context when no HTTP response was received. */
    private function providerExceptionLogContext(
        ?int $durationMs,
        ?float $requestStartedAt,
        mixed $message
    ): array {
        if ($durationMs === null && $requestStartedAt !== null) {
            $durationMs = (int) round((microtime(true) - $requestStartedAt) * 1000);
        }

        return [
            'http_status' => null,
            'provider_error_code' => null,
            'provider_error_type' => null,
            'retry_after' => null,
            'provider_request_id' => null,
            'error_message' => $this->sanitizeProviderErrorMessage($message),
            'request_duration_ms' => $durationMs,
        ];
    }

    private function sanitizeProviderIdentifier(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }

        $identifier = preg_replace('/[^A-Za-z0-9_.:-]/', '', (string) $value) ?? '';
        return $identifier === '' ? null : substr($identifier, 0, 128);
    }

    private function sanitizeProviderHeader(mixed $value): ?string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return null;
        }

        $header = preg_replace('/[\r\n\x00-\x1F\x7F]/', '', (string) $value) ?? '';
        return $header === '' ? null : mb_substr($this->sanitizeProviderErrorMessage($header), 0, 128);
    }

    private function providerErrorMessage(Response $response): string
    {
        $error = $response->json('error');
        $message = is_array($error)
            ? ($error['message'] ?? $response->json('message'))
            : (is_string($error) ? $error : $response->json('message'));

        return $this->sanitizeProviderErrorMessage($message);
    }

    /** Parse provider body hints such as "try again in 12.5s" or "try again in 1m5s". */
    private function providerRetryDelayFromMessage(string $message): ?int
    {
        if (preg_match('/try\s+again\s+in\s+(?:(\d+(?:\.\d+)?)\s*m)?\s*(?:(\d+(?:\.\d+)?)\s*s)?/i', $message, $matches) !== 1) {
            return null;
        }

        $minutes = isset($matches[1]) && $matches[1] !== '' ? (float) $matches[1] : 0.0;
        $seconds = isset($matches[2]) && $matches[2] !== '' ? (float) $matches[2] : 0.0;
        $milliseconds = (int) ceil((($minutes * 60.0) + $seconds) * 1000);

        return $milliseconds > 0 ? $milliseconds : null;
    }

    /** Convert valid Retry-After delta-seconds or HTTP-date values to milliseconds. */
    private function retryAfterMilliseconds(mixed $retryAfter): ?int
    {
        if (!is_string($retryAfter)) {
            return null;
        }

        $retryAfter = trim($retryAfter);
        if ($retryAfter === '') {
            return null;
        }

        if (ctype_digit($retryAfter)) {
            if (strlen($retryAfter) > 7) {
                return PHP_INT_MAX;
            }

            return (int) $retryAfter * 1000;
        }

        $retryAt = \DateTimeImmutable::createFromFormat(DATE_RFC7231, $retryAfter);
        $parseErrors = \DateTimeImmutable::getLastErrors();
        if (
            !$retryAt ||
            ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
        ) {
            return null;
        }

        return max(0, $retryAt->getTimestamp() - time()) * 1000;
    }

    private function sanitizeProviderErrorMessage(mixed $message): string
    {
        if (!is_string($message) || trim($message) === '') {
            return 'Provider tidak memberikan pesan error.';
        }

        $safe = trim($message);
        $safe = preg_replace('/\bBearer\s+[^\s,;]+/i', 'Bearer [REDACTED]', $safe) ?? $safe;
        $safe = preg_replace('/((?:authorization|api[_-]?key|access[_-]?token|secret|token)\s*[:=]\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;&]+)/i', '$1[REDACTED]', $safe) ?? $safe;
        $safe = preg_replace('/([?&](?:key|api_key|access_token|token)=)[^&\s]+/i', '$1[REDACTED]', $safe) ?? $safe;
        $safe = preg_replace('/\b(?:gsk_[A-Za-z0-9_-]+|AIza[A-Za-z0-9_-]{20,}|sk-[A-Za-z0-9_-]{12,})\b/i', '[REDACTED]', $safe) ?? $safe;

        return mb_substr($safe, 0, 500);
    }

    /**
     * Project a proposed opening center onto a finite wall segment only after
     * checking its distance and its along-segment position.
     *
     * Coordinates are normalized percentages. The perpendicular tolerance is
     * 2.5% of segment length, bounded to 0.25-0.75 percentage points so short
     * walls retain a usable allowance without accepting candidates from nearby
     * rooms, while long walls do not gain an unbounded tolerance.
     *
     * @return array{status:string,x:float,y:float,distance:float,tolerance:float}
     */
    private function projectOpeningCenterToWall(
        float $pointX,
        float $pointY,
        float $x1,
        float $y1,
        float $x2,
        float $y2
    ): array {
        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $lengthSquared = ($dx * $dx) + ($dy * $dy);
        $wallLength = sqrt($lengthSquared);

        if (!is_finite($wallLength) || $lengthSquared <= 0.000001) {
            return [
                'status' => 'invalid_wall_geometry',
                'x' => $x1,
                'y' => $y1,
                'distance' => INF,
                'tolerance' => 0.0,
            ];
        }

        $tolerance = $this->openingWallDistanceTolerance($wallLength);
        $rawT = ((($pointX - $x1) * $dx) + (($pointY - $y1) * $dy)) / $lengthSquared;
        $alongSegmentOverrun = $rawT < 0
            ? -$rawT * $wallLength
            : ($rawT > 1 ? ($rawT - 1) * $wallLength : 0.0);

        if ($alongSegmentOverrun > $tolerance) {
            return [
                'status' => 'projection_outside_wall',
                'x' => $pointX,
                'y' => $pointY,
                'distance' => $alongSegmentOverrun,
                'tolerance' => $tolerance,
            ];
        }

        $t = max(0.0, min(1.0, $rawT));
        $projectedX = $x1 + ($t * $dx);
        $projectedY = $y1 + ($t * $dy);
        $distance = hypot($pointX - $projectedX, $pointY - $projectedY);

        if ($distance > $tolerance) {
            return [
                'status' => 'candidate_too_far_from_wall',
                'x' => $pointX,
                'y' => $pointY,
                'distance' => $distance,
                'tolerance' => $tolerance,
            ];
        }

        return [
            'status' => 'valid',
            'x' => $projectedX,
            'y' => $projectedY,
            'distance' => $distance,
            'tolerance' => $tolerance,
        ];
    }

    private function openingWallDistanceTolerance(float $wallLength): float
    {
        return max(0.25, min(0.75, $wallLength * 0.025));
    }

    /**
     * Return the diagnostic category only when both candidates describe the
     * same physical opening on the same or directly connected wall segments.
     */
    private function duplicateOpeningReason(
        array $candidate,
        array $existing,
        array $wallSegments
    ): ?string {
        if ((int) ($candidate['room_id'] ?? 0) !== (int) ($existing['room_id'] ?? 0)) {
            $candidateFloor = $this->normalizeRoomFloor($candidate['floor'] ?? null);
            $existingFloor = $this->normalizeRoomFloor($existing['floor'] ?? null);

            // Never discard a possible cross-floor opening. Unknown floor data
            // is surfaced for review instead of guessed from image coordinates.
            if ($candidateFloor === null || $existingFloor === null || $candidateFloor !== $existingFloor) {
                return null;
            }
        }

        $detectedInDifferentCrops = is_string($candidate['_source_crop_id'] ?? null)
            && is_string($existing['_source_crop_id'] ?? null)
            && $candidate['_source_crop_id'] !== $existing['_source_crop_id'];
        $centerTolerance = $detectedInDifferentCrops ? 0.65 : 0.20;
        if (hypot($candidate['x'] - $existing['x'], $candidate['y'] - $existing['y']) > $centerTolerance) {
            return null;
        }

        $candidateWall = $wallSegments[$candidate['wall_id']] ?? null;
        $existingWall = $wallSegments[$existing['wall_id']] ?? null;
        if ($candidateWall === null || $existingWall === null) {
            return null;
        }

        $candidateHorizontal = abs($candidateWall['y2'] - $candidateWall['y1'])
            <= abs($candidateWall['x2'] - $candidateWall['x1']);
        $existingHorizontal = abs($existingWall['y2'] - $existingWall['y1'])
            <= abs($existingWall['x2'] - $existingWall['x1']);
        if ($candidateHorizontal !== $existingHorizontal) {
            return null;
        }

        $candidateSpan = (float) ($candidateHorizontal ? $candidate['width'] : $candidate['height']);
        $existingSpan = (float) ($existingHorizontal ? $existing['width'] : $existing['height']);
        $smallerSpan = min($candidateSpan, $existingSpan);
        if ($smallerSpan <= 0) {
            return null;
        }

        $centerDelta = abs($candidateHorizontal
            ? $candidate['x'] - $existing['x']
            : $candidate['y'] - $existing['y']);
        $overlap = max(0.0, $smallerSpan - $centerDelta);
        if (($overlap / $smallerSpan) < 0.50) {
            return null;
        }

        if ((int) $candidate['wall_id'] === (int) $existing['wall_id']) {
            return 'duplicate_same_wall';
        }

        return $this->wallSegmentsAreContiguous($candidateWall, $existingWall)
            ? 'duplicate_cross_wall'
            : null;
    }

    private function normalizeRoomFloor(mixed $floor): ?string
    {
        if (!is_string($floor) || trim($floor) === '') return null;
        $normalized = mb_strtoupper(preg_replace('/\s+/', ' ', trim($floor)) ?? trim($floor), 'UTF-8');
        if (preg_match('/^(?:LT\.?\s*|LANTAI\s*)?(\d+)$/u', $normalized, $matches) === 1) {
            return 'FLOOR:' . $matches[1];
        }
        return $normalized;
    }

    /**
     * Segments are considered contiguous when they are nearly collinear and
     * overlap or meet within 0.25 normalized percentage points.
     */
    private function wallSegmentsAreContiguous(array $a, array $b): bool
    {
        $adx = $a['x2'] - $a['x1'];
        $ady = $a['y2'] - $a['y1'];
        $bdx = $b['x2'] - $b['x1'];
        $bdy = $b['y2'] - $b['y1'];
        $lengthA = hypot($adx, $ady);
        $lengthB = hypot($bdx, $bdy);

        if ($lengthA <= 0.000001 || $lengthB <= 0.000001) {
            return false;
        }

        $parallelCosine = abs((($adx * $bdx) + ($ady * $bdy)) / ($lengthA * $lengthB));
        if ($parallelCosine < cos(deg2rad(8))) {
            return false;
        }

        $unitX = $adx / $lengthA;
        $unitY = $ady / $lengthA;
        $offsetB1X = $b['x1'] - $a['x1'];
        $offsetB1Y = $b['y1'] - $a['y1'];
        $offsetB2X = $b['x2'] - $a['x1'];
        $offsetB2Y = $b['y2'] - $a['y1'];
        $lineDistanceB1 = abs(($offsetB1X * $unitY) - ($offsetB1Y * $unitX));
        $lineDistanceB2 = abs(($offsetB2X * $unitY) - ($offsetB2Y * $unitX));

        if (max($lineDistanceB1, $lineDistanceB2) > 0.25) {
            return false;
        }

        $bProjection1 = ($offsetB1X * $unitX) + ($offsetB1Y * $unitY);
        $bProjection2 = ($offsetB2X * $unitX) + ($offsetB2Y * $unitY);
        $bMin = min($bProjection1, $bProjection2);
        $bMax = max($bProjection1, $bProjection2);
        $gap = max(0.0, max(0.0 - $bMax, $bMin - $lengthA));

        return $gap <= 0.25;
    }

    /** Prefer confidence, then a stable ID/coordinate key when confidence ties. */
    private function shouldPreferOpeningCandidate(array $candidate, array $existing): bool
    {
        if ($candidate['confidence'] !== $existing['confidence']) {
            return $candidate['confidence'] > $existing['confidence'];
        }

        $candidateKey = sprintf(
            '%010d|%010d|%010.4f|%010.4f|%s|%s',
            $candidate['wall_id'],
            $candidate['room_id'],
            $candidate['x'],
            $candidate['y'],
            $candidate['type'],
            $candidate['side']
        );
        $existingKey = sprintf(
            '%010d|%010d|%010.4f|%010.4f|%s|%s',
            $existing['wall_id'],
            $existing['room_id'],
            $existing['x'],
            $existing['y'],
            $existing['type'],
            $existing['side']
        );

        return strcmp($candidateKey, $existingKey) < 0;
    }

    /**
     * Return review flags without discarding candidates that may represent
     * distinct openings on the same wall.
     *
     * @return list<string>
     */
    private function openingReviewFlags(array $candidate, array $candidates, array $wallSegments): array
    {
        $flags = [];
        $evidenceStatus = (string) ($candidate['visual_evidence_status'] ?? 'missing_or_generic');
        if ($evidenceStatus !== 'provider_reported_localized') {
            $flags[] = 'visual_evidence_' . $evidenceStatus;
        }
        $reason = mb_strtolower((string) ($candidate['reason'] ?? ''), 'UTF-8');
        $claimsWest = preg_match('/\b(?:west|barat)\b/u', $reason) === 1;
        $claimsEast = preg_match('/\b(?:east|timur)\b/u', $reason) === 1;

        if (
            ($claimsWest && (float) $candidate['x'] > 50) ||
            ($claimsEast && (float) $candidate['x'] < 50) ||
            ($claimsWest && $claimsEast)
        ) {
            $flags[] = 'reason_direction_conflicts_with_horizontal_position';
        }

        $wall = $wallSegments[$candidate['wall_id']] ?? null;
        if ($wall !== null) {
            $horizontal = abs($wall['y2'] - $wall['y1']) <= abs($wall['x2'] - $wall['x1']);
            $nearbySameWallPredictions = 0;

            foreach ($candidates as $other) {
                if (
                    (int) $other['wall_id'] !== (int) $candidate['wall_id'] ||
                    (int) $other['room_id'] !== (int) $candidate['room_id'] ||
                    $other['type'] !== $candidate['type']
                ) {
                    continue;
                }

                $axisDelta = abs($horizontal
                    ? $other['x'] - $candidate['x']
                    : $other['y'] - $candidate['y']);

                if ($axisDelta > 0 && $axisDelta <= 5.0) {
                    $nearbySameWallPredictions++;
                }
            }

            if ($nearbySameWallPredictions > 0) {
                $flags[] = 'nearby_same_wall_predictions_need_separate_visual_confirmation';
            }
        }

        if ($this->normalizeRoomFloor($candidate['floor'] ?? null) === null) {
            $flags[] = 'room_floor_unknown_review_required';
        }

        // The current pipeline localizes evidence reported by the provider, but
        // it does not independently verify pixels. Every candidate therefore
        // needs an explicit visual check before it can be applied.
        $flags[] = 'pixel_verification_unavailable';

        return array_values(array_unique($flags));
    }

    /**
     * Terapkan hasil analisis AI.
     */
    public function apply(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'batch_id' => ['required', 'uuid'],
            'review_confirmed' => ['required', 'accepted'],
            'openings' => ['required', 'array'],
            'openings.*.room_id' => ['nullable', 'integer'],
            'openings.*.wall_id' => ['nullable', 'integer'],
            'openings.*.x' => ['required', 'numeric', 'between:0,100'],
            'openings.*.y' => ['required', 'numeric', 'between:0,100'],
            'openings.*.width' => ['required', 'numeric', 'min:0.25'],
            'openings.*.height' => ['required', 'numeric', 'min:0.25'],
            'openings.*.type' => ['required', 'in:door,opening,gate'],
            'openings.*.side' => [
                'nullable',
                'in:top,right,bottom,left,custom',
            ],
            'openings.*.swing' => [
                'nullable',
                'in:in,out,both,none',
            ],
            'openings.*.confidence' => [
                'nullable',
                'numeric',
                'between:0,1',
            ],
            'openings.*.reason' => ['nullable', 'string'],
        ]);

        try {
            $roomIds = collect($validated['openings'])->pluck('room_id')->filter()->map(fn ($id) => (int) $id)->unique();
            $wallIds = collect($validated['openings'])->pluck('wall_id')->filter()->map(fn ($id) => (int) $id)->unique();
            $roomsById = $map->rooms()->whereIn('id', $roomIds)->get()->keyBy('id');
            $wallsById = $map->walls()->whereIn('id', $wallIds)->get()->keyBy('id');
            if ($roomsById->count() !== $roomIds->count() || $wallsById->count() !== $wallIds->count()) {
                return response()->json(['success' => false, 'message' => 'Sebagian kandidat Opening terhubung ke Room/Wall di luar denah ini.'], 422);
            }

            foreach ($validated['openings'] as $index => $candidate) {
                $roomId = isset($candidate['room_id']) ? (int) $candidate['room_id'] : null;
                $wallId = isset($candidate['wall_id']) ? (int) $candidate['wall_id'] : null;
                if ($wallId !== null && $roomId !== null) {
                    $wallRoomId = $wallsById[$wallId]->room_id;
                    if ($wallRoomId !== null && (int) $wallRoomId !== $roomId) {
                        return response()->json(['success' => false, 'message' => "Kandidat Opening #" . ($index + 1) . ' menghubungkan Room dan Wall yang berbeda.'], 422);
                    }
                }
                if ($roomId === null && $wallId !== null && $wallsById[$wallId]->room_id !== null) {
                    $validated['openings'][$index]['room_id'] = (int) $wallsById[$wallId]->room_id;
                }
            }

            $count = DB::transaction(function () use ($map, $validated) {
                // Re-analysis replaces the previous AI set, never admin-created rows.
                Opening::where('map_id', $map->id)
                    ->whereNotNull('ai_batch_id')
                    ->delete();

                $count = 0;

                foreach ($validated['openings'] as $opening) {
                    $roomId = $opening['room_id'] ?? null;
                    $wallId = $opening['wall_id'] ?? null;

                    if (
                        $roomId !== null &&
                        !$map->rooms()->whereKey($roomId)->exists()
                    ) {
                        $roomId = null;
                    }

                    if (
                        $wallId !== null &&
                        !$map->walls()->whereKey($wallId)->exists()
                    ) {
                        $wallId = null;
                    }


                    $side = $opening['side'] ?? 'custom';

                    $x = (float) $opening['x'];
                    $y = (float) $opening['y'];
                    $width = max(0.25, min(30, (float) $opening['width']));
                    $height = max(0.25, min(30, (float) $opening['height']));

                    $isVertical = in_array($side, ['left', 'right'], true);

                    if ($side === 'custom') {
                        // Untuk custom, ikuti orientasi dimensi marker.
                        $isVertical = $height > $width;
                    }

                    if ($isVertical) {
                        $x1 = $x;
                        $y1 = $y - ($height / 2);
                        $x2 = $x;
                        $y2 = $y + ($height / 2);
                    } else {
                        $x1 = $x - ($width / 2);
                        $y1 = $y;
                        $x2 = $x + ($width / 2);
                        $y2 = $y;
                    }

                    Opening::create([
                        'map_id' => $map->id,
                        'room_id' => $roomId,
                        'wall_id' => $wallId,
                        'x' => round(max(0, min(100, ($x1 + $x2) / 2)), 4),
                        'y' => round(max(0, min(100, ($y1 + $y2) / 2)), 4),
                        'width' => round($width, 4),
                        'height' => round($height, 4),
                        'x1' => round(max(0, min(100, $x1)), 4),
                        'y1' => round(max(0, min(100, $y1)), 4),
                        'x2' => round(max(0, min(100, $x2)), 4),
                        'y2' => round(max(0, min(100, $y2)), 4),
                        'type' => $opening['type'],
                        'side' => $side,
                        'swing' => $opening['swing'] ?? 'none',
                        'confidence' => $opening['confidence'] ?? null,
                        'reason' => $opening['reason'] ?? null,
                        'ai_batch_id' => $validated['batch_id'],
                    ]);

                    $count++;

                }

                return $count;
            });

            return response()->json([
                'success' => true,
                'message' => $count.' opening berhasil diterapkan.',
                'count' => $count,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI OPENING APPLY ERROR', [
                'map_id' => $map->id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menerapkan opening: '.$e->getMessage(),
            ], 500);
        }
    }
}
