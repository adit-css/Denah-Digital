<?php

namespace App\Http\Controllers\Admin;

use App\Ai\Agents\SchoolRoomInfoAnalyzer;
use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Files;
use Throwable;

class AiRoomInfoController extends Controller
{
    public function analyze(Map $map): JsonResponse
    {
        if (!$map->image) {
            return response()->json(['success' => false, 'message' => 'Denah ini belum memiliki gambar.'], 422);
        }

        $imagePath = public_path($map->image);
        if (!is_file($imagePath)) {
            return response()->json(['success' => false, 'message' => 'File gambar denah tidak ditemukan.'], 404);
        }

        $rooms = $map->rooms()->orderBy('floor')->orderBy('name')->get();
        if ($rooms->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Belum ada Room untuk diisi informasinya.'], 422);
        }

        $allowedRooms = $rooms->keyBy('id');
        $seen = [];
        $suggestions = [];
        $failedBatches = [];
        $successfulBatches = [];
        // Pertahankan batch awal yang efisien. Bila Groq fallback menolak jumlah
        // token output, batch itu otomatis dipecah menjadi bagian yang lebih kecil.
        $batchSize = 6; // Keep fallback output comfortably below Groq's 1000 OTPM ceiling.
        $roomBatches = $rooms->chunk($batchSize)->values();
        $processedBatchCount = 0;

        foreach ($roomBatches as $batchIndex => $batchRooms) {
            $adaptiveResult = $this->analyzeRoomInfoBatchAdaptive(
                $batchRooms,
                $imagePath,
                (string) ($batchIndex + 1),
            );

            foreach ($adaptiveResult['successes'] as $batchResult) {
                $processedBatchCount++;
                $batchSuggestionCount = 0;

                foreach ($batchResult['rooms'] as $suggestion) {
                    if (!is_array($suggestion) || !isset($suggestion['room_id']) || !is_numeric($suggestion['room_id'])) {
                        continue;
                    }

                    $roomId = (int) $suggestion['room_id'];
                    if (!$batchRooms->contains('id', $roomId) || !$allowedRooms->has($roomId) || isset($seen[$roomId])) {
                        continue;
                    }

                    $seen[$roomId] = true;
                    $room = $allowedRooms[$roomId];

                    $facilities = collect(is_array($suggestion['facilities'] ?? null) ? $suggestion['facilities'] : [])
                        ->filter(fn ($item) => is_string($item) && trim($item) !== '')
                        ->map(fn ($item) => mb_substr(trim($item), 0, 80))
                        ->unique(fn ($item) => mb_strtolower($item, 'UTF-8'))
                        ->take(30)
                        ->values()
                        ->all();

                    // Bila AI tidak mengirim fasilitas, isi saran generik yang tetap
                    // harus dikonfirmasi sekolah dan tidak dianggap inventaris terverifikasi.
                    $usedFacilityFallback = $facilities === [];
                    if ($usedFacilityFallback) {
                        $facilities = $this->suggestFacilitiesForRoom($room->name, $suggestion['function'] ?? $room->function);
                    }

                    $candidateCode = $this->nullableText($suggestion['code'] ?? null, 50);
                    if ($candidateCode === null && preg_match('/^\s*R\.?\s*(\d+)\s*$/iu', (string) $room->name, $codeMatch)) {
                        $candidateCode = 'R' . $codeMatch[1];
                    }
                    if ($candidateCode === null && is_string($room->code) && trim($room->code) !== '') {
                        $candidateCode = trim($room->code);
                    }

                    $suggestions[] = [
                        'room_id' => $roomId,
                        'name' => $room->name,
                        'code' => $candidateCode,
                        'current_code' => $room->code,
                        'floor' => $room->floor,
                        'current_function' => $room->function,
                        'current_capacity' => $room->capacity,
                        'current_description' => $room->description,
                        'current_facilities' => $room->facilities ?? [],
                        'function' => $this->nullableText($suggestion['function'] ?? null, 255),
                        'description' => $this->nullableText($suggestion['description'] ?? null, 1500),
                        'capacity' => isset($suggestion['capacity']) && is_numeric($suggestion['capacity'])
                            ? max(0, min(10000, (int) $suggestion['capacity']))
                            : null,
                        'facilities' => $facilities,
                        'confidence' => isset($suggestion['confidence']) && is_numeric($suggestion['confidence'])
                            ? max(0, min(1, (float) $suggestion['confidence']))
                            : null,
                        'evidence_notes' => $this->nullableText(
                            trim((string) ($suggestion['evidence_notes'] ?? ''))
                                . ($usedFacilityFallback && $facilities !== []
                                    ? ' Saran fasilitas umum dibuat berdasarkan fungsi ruangan; konfirmasi ketersediaannya dengan pihak sekolah.'
                                    : ''),
                            500
                        ),
                    ];
                    $batchSuggestionCount++;
                }

                $successfulBatches[] = [
                    'batch' => $batchResult['batch'],
                    'provider' => $batchResult['provider'],
                    'suggestion_count' => $batchSuggestionCount,
                ];
            }

            foreach ($adaptiveResult['failures'] as $failure) {
                $processedBatchCount++;
                $failedBatches[] = $failure;
                Log::warning('AI ROOM INFO BATCH FAILED', [
                    'map_id' => $map->id,
                    'batch' => $failure['batch'],
                    'room_ids' => $failure['room_ids'],
                    'error' => $failure['message'],
                ]);
            }
        }

        if ($suggestions === [] && $failedBatches !== []) {
            return response()->json([
                'success' => false,
                'message' => 'Semua batch AI informasi Room gagal. Periksa koneksi provider Gemini/Groq dan kuota API.',
                'failed_batches' => $failedBatches,
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => count($suggestions) . ' draf informasi Room berhasil dianalisis. Periksa dan edit sebelum menerapkan.',
            'room_count' => $rooms->count(),
            'suggestion_count' => count($suggestions),
            'missing_count' => $rooms->count() - count($suggestions),
            'batch_count' => $roomBatches->count(),
            'processed_batch_count' => $processedBatchCount,
            'failed_batches' => $failedBatches,
            'successful_batches' => $successfulBatches,
            'suggestions' => $suggestions,
        ]);
    }

    public function apply(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'overwrite' => ['sometimes', 'boolean'],
            'rooms' => ['required', 'array', 'min:1', 'max:500'],
            'rooms.*.room_id' => ['required', 'integer', 'min:1'],
            'rooms.*.code' => ['nullable', 'string', 'max:50'],
            'rooms.*.function' => ['nullable', 'string', 'max:255'],
            'rooms.*.description' => ['nullable', 'string', 'max:5000'],
            'rooms.*.capacity' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rooms.*.facilities' => ['nullable', 'array', 'max:30'],
            'rooms.*.facilities.*' => ['string', 'max:80'],
        ]);

        $roomIds = collect($validated['rooms'])->pluck('room_id')->map(fn ($id) => (int) $id)->unique()->values();
        if ($map->rooms()->whereIn('id', $roomIds)->count() !== $roomIds->count()) {
            return response()->json(['success' => false, 'message' => 'Ada Room yang tidak termasuk dalam denah ini.'], 422);
        }

        $overwrite = (bool) ($validated['overwrite'] ?? false);
        $updatedCount = 0;

        try {
            DB::transaction(function () use ($map, $validated, $overwrite, &$updatedCount): void {
                foreach ($validated['rooms'] as $suggestion) {
                    $room = Room::query()
                        ->where('map_id', $map->id)
                        ->whereKey((int) $suggestion['room_id'])
                        ->lockForUpdate()
                        ->first();
                    if (!$room) {
                        throw ValidationException::withMessages(['rooms' => ['Room berubah atau tidak ditemukan. Muat ulang halaman.']]);
                    }

                    $values = [];
                    $candidateCode = trim((string) ($suggestion['code'] ?? ''));
                    $existingCode = trim((string) ($room->code ?? ''));
                    if ($candidateCode !== '' && ($overwrite || $existingCode === '')) {
                        $values['code'] = $candidateCode;
                    }

                    foreach (['function', 'description'] as $field) {
                        $candidate = trim((string) ($suggestion[$field] ?? ''));
                        $existingValue = trim((string) ($room->{$field} ?? ''));
                        $isGeneratedPlaceholder = $field === 'description'
                            && in_array(mb_strtolower($existingValue, 'UTF-8'), [
                                'objek hasil deteksi ai.',
                                'objek hasil deteksi ai',
                            ], true);
                        $isExistingValueEmpty = $existingValue === '' || $isGeneratedPlaceholder;

                        if ($candidate !== '' && ($overwrite || $isExistingValueEmpty)) {
                            $values[$field] = $candidate;
                        }
                    }

                    if (isset($suggestion['capacity']) && $suggestion['capacity'] !== ''
                        && ($overwrite || $room->capacity === null)) {
                        $values['capacity'] = (int) $suggestion['capacity'];
                    }

                    $incomingFacilities = collect($suggestion['facilities'] ?? [])
                        ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                        ->map(fn ($value) => trim($value))
                        ->unique(fn ($value) => mb_strtolower($value, 'UTF-8'))
                        ->take(30)
                        ->values();
                    $facilities = $overwrite
                        ? $incomingFacilities
                        : collect($room->facilities ?? [])->merge($incomingFacilities)
                            ->unique(fn ($value) => mb_strtolower((string) $value, 'UTF-8'))
                            ->take(30)
                            ->values();
                    if ($overwrite || ($incomingFacilities->isNotEmpty() && $facilities->all() !== ($room->facilities ?? []))) {
                        $values['facilities'] = $facilities->all();
                    }

                    if ($values !== []) {
                        $room->forceFill($values)->save();
                        $updatedCount++;
                    }
                }
            }, 3);

            return response()->json([
                'success' => true,
                'updated_rooms' => $updatedCount,
                'message' => $updatedCount . ' Room berhasil diperbarui. Data yang sudah terisi tidak ditimpa kecuali opsi timpa diaktifkan.',
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('AI ROOM INFO APPLY ERROR', [
                'map_id' => $map->id,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['success' => false, 'message' => 'Gagal menerapkan informasi Room: ' . $e->getMessage()], 500);
        }
    }

    /** Build a compact prompt for a subset of existing Room rows. */
    private function buildRoomInfoPrompt($batchRooms): string
    {
        $roomRows = $batchRooms->map(fn (Room $room) => [
            'room_id' => (int) $room->id,
            'name' => $room->name,
            'code' => $room->code,
            'floor' => $room->floor,
            'current_function' => $room->function,
            'current_capacity' => $room->capacity,
            'current_description' => $room->description,
            'current_facilities' => $room->facilities ?? [],
            'box' => [
                'x' => $room->x,
                'y' => $room->y,
                'width' => $room->width,
                'height' => $room->height,
            ],
        ])->values()->all();

        return <<<'PROMPT'
Buat tepat satu draf informasi JSON untuk setiap Room pada daftar ini. Jangan membuat Room baru atau mengubah room_id.
ROOM RECORDS:
PROMPT
            . "\n" . json_encode($roomRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . <<<'PROMPT'

Koordinat box adalah persentase 0–100 terhadap seluruh gambar. Gunakan label di dalam kotak Room; jangan mengambil teks/fasilitas dari kotak tetangga.
- function dan description: Bahasa Indonesia, ringkas dan sesuai label/fungsi; description maksimal sekitar 180 karakter.
- code: isi hanya jika kode benar-benar terbaca atau jelas dari nama berpola R 1, R 2, dst. Normalisasikan R 28 menjadi R28. Jangan gunakan LT.1/LT.2. Jika tidak yakin, null.
- capacity: angka hanya jika tertulis/tersedia; selain itu null.
- facilities: isi 2–4 SARAN fasilitas yang relevan dengan fungsi ruangan. Ini rekomendasi untuk ditinjau, bukan bukti bahwa fasilitas sudah tersedia. Jangan mengambil fasilitas dari ruangan sebelah. Bila jenis ruangan tidak jelas, gunakan array kosong.
- evidence_notes: maksimal sekitar 120 karakter; sebutkan label visual atau bahwa fasilitas adalah rekomendasi fungsi yang perlu dikonfirmasi.
- confidence: angka 0 sampai 1 hanya bila dapat diperkirakan; jangan mengarang kepastian.
Kembalikan semua room_id tepat satu kali.

FORMAT WAJIB: JSON valid saja, root object memiliki properti "rooms" berupa array. Setiap item memiliki room_id, code, function, description, capacity, facilities, confidence, evidence_notes. Tanpa Markdown atau teks tambahan.
PROMPT;
    }

    /**
     * Split only when Groq explicitly rejects the requested output-token budget.
     * This prevents one oversized fallback batch from losing 18 Room suggestions.
     *
     * @return array{successes: array<int,array>, failures: array<int,array>}
     */
    private function analyzeRoomInfoBatchAdaptive($batchRooms, string $imagePath, string $batchLabel): array
    {
        try {
            $result = $this->analyzeRoomInfoBatch($this->buildRoomInfoPrompt($batchRooms), $imagePath);

            return [
                'successes' => [[
                    'batch' => $batchLabel,
                    'provider' => $result['provider'],
                    'rooms' => $result['rooms'],
                ]],
                'failures' => [],
            ];
        } catch (Throwable $e) {
            if ($batchRooms->count() > 1 && $this->isOutputTokenLimitFailure($e->getMessage())) {
                $splitSize = (int) ceil($batchRooms->count() / 2);
                $successes = [];
                $failures = [];

                foreach ($batchRooms->chunk($splitSize)->values() as $index => $smallerBatch) {
                    $child = $this->analyzeRoomInfoBatchAdaptive(
                        $smallerBatch,
                        $imagePath,
                        $batchLabel . '.' . ($index + 1),
                    );
                    $successes = array_merge($successes, $child['successes']);
                    $failures = array_merge($failures, $child['failures']);
                }

                return ['successes' => $successes, 'failures' => $failures];
            }

            return [
                'successes' => [],
                'failures' => [[
                    'batch' => $batchLabel,
                    'room_ids' => $batchRooms->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'message' => mb_substr($e->getMessage(), 0, 1200),
                ]],
            ];
        }
    }

    private function isOutputTokenLimitFailure(string $message): bool
    {
        $message = mb_strtolower($message, 'UTF-8');

        return str_contains($message, 'output tokens per minute')
            || str_contains($message, 'otpm')
            || str_contains($message, 'expected output tokens exceed')
            || str_contains($message, 'request too large for model');
    }

    /**
     * Analyze one batch with Gemini first and Groq as a fallback.
     * Gemini overload/rate-limit errors are retried once before falling back.
     */
    private function analyzeRoomInfoBatch(string $prompt, string $imagePath): array
    {
        $geminiError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = (new SchoolRoomInfoAnalyzer())->prompt(
                    $prompt,
                    provider: 'gemini',
                    model: 'gemini-3.5-flash-lite',
                    timeout: 120,
                    attachments: [Files\Image::fromPath($imagePath)],
                );

                $rooms = $response['rooms'] ?? null;
                if (!is_array($rooms)) {
                    throw new \RuntimeException('Gemini mengembalikan struktur JSON tanpa daftar rooms.');
                }

                return [
                    'provider' => 'gemini',
                    'rooms' => $rooms,
                ];
            } catch (Throwable $e) {
                $geminiError = $e;
                Log::warning('AI ROOM INFO GEMINI ATTEMPT FAILED', [
                    'attempt' => $attempt,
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
            $rooms = $this->requestGroqRoomInfo($prompt, $imagePath);

            Log::info('AI ROOM INFO GROQ FALLBACK SUCCEEDED', [
                'suggestion_count' => count($rooms),
                'gemini_error' => $geminiError?->getMessage(),
            ]);

            return [
                'provider' => 'groq:' . (env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b')),
                'rooms' => $rooms,
            ];
        } catch (Throwable $groqError) {
            Log::warning('AI ROOM INFO GROQ FALLBACK FAILED', [
                'gemini_error' => $geminiError?->getMessage(),
                'groq_error' => $groqError->getMessage(),
            ]);

            throw new \RuntimeException(
                'Gemini gagal: ' . ($geminiError?->getMessage() ?? 'respons tidak valid')
                . ' | Fallback Groq gagal: ' . $groqError->getMessage(),
                previous: $groqError,
            );
        }
    }

    /** Send a vision + JSON request using the same Groq model as AI Opening. */
    private function requestGroqRoomInfo(string $prompt, string $imagePath): array
    {
        $apiKey = config('ai.providers.groq.key') ?: env('GROQ_API_KEY');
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

        $model = env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b');
        $encodedImage = base64_encode($imageContents);
        $lastError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::withToken($apiKey)
                    ->acceptJson()
                    ->timeout(120)
                    ->connectTimeout(15)
                    ->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => $model,
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' => 'Return valid json only. The response must be a json object with a root rooms array. Do not use Markdown fences or commentary.',
                            ],
                            [
                                'role' => 'user',
                                'content' => [
                                    ['type' => 'text', 'text' => $prompt],
                                    ['type' => 'image_url', 'image_url' => [
                                        'url' => 'data:' . $mimeType . ';base64,' . $encodedImage,
                                    ]],
                                ],
                            ],
                        ],
                        'response_format' => ['type' => 'json_object'],
                        'temperature' => 0.1,
                        'max_completion_tokens' => 900,
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    $decoded = $this->decodeRoomInfoJson($content);
                    if (is_array($decoded['rooms'] ?? null)) {
                        return $decoded['rooms'];
                    }
                    throw new \RuntimeException('Groq mengembalikan JSON tanpa daftar rooms.');
                }

                $providerMessage = $response->json('error.message')
                    ?? $response->json('message')
                    ?? ('HTTP ' . $response->status());
                $lastError = new \RuntimeException('Groq HTTP ' . $response->status() . ': ' . $providerMessage);

                $messageLower = mb_strtolower((string) $providerMessage, 'UTF-8');
                $isDailyQuota = str_contains($messageLower, 'per day')
                    || str_contains($messageLower, 'daily limit')
                    || str_contains($messageLower, 'daily token');
                $isRetryable = in_array($response->status(), [408, 429, 500, 502, 503, 504], true);

                $isOutputTokenLimit = $this->isOutputTokenLimitFailure((string) $providerMessage);
                if ($attempt < 2 && $isRetryable && !$isDailyQuota && !$isOutputTokenLimit) {
                    $retryAfter = $response->header('Retry-After');
                    $delaySeconds = is_numeric($retryAfter)
                        ? max(1, min(8, (int) $retryAfter))
                        : 3;
                    Sleep::for($delaySeconds)->seconds();
                    continue;
                }

                break;
            } catch (Throwable $e) {
                $lastError = $e;
                if ($attempt < 2 && $this->isTransientProviderFailure($e->getMessage())) {
                    Sleep::for(3)->seconds();
                    continue;
                }
                break;
            }
        }

        throw $lastError ?? new \RuntimeException('Groq gagal memproses batch informasi Room.');
    }

    private function decodeRoomInfoJson(mixed $content): ?array
    {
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

        if (!is_array($decoded)) {
            return null;
        }

        if (isset($decoded['rooms']) && is_array($decoded['rooms'])) {
            return $decoded;
        }

        foreach (['data', 'result'] as $key) {
            if (isset($decoded[$key]) && is_array($decoded[$key])) {
                $nested = $this->decodeRoomInfoJson($decoded[$key]);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    private function isTransientProviderFailure(string $message): bool
    {
        $message = mb_strtolower($message, 'UTF-8');

        foreach ([
            'overloaded',
            'rate limit',
            'too many requests',
            'http 429',
            'http 502',
            'http 503',
            'http 504',
            'temporarily unavailable',
            'resource exhausted',
            'capacity',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }


    /**
     * Conservative, editable facility suggestions used only when the AI omits them.
     * They describe common equipment for a room type, not confirmed school inventory.
     */
    private function suggestFacilitiesForRoom(string $roomName, mixed $roomFunction): array
    {
        $label = mb_strtolower(trim($roomName . ' ' . (is_string($roomFunction) ? $roomFunction : '')), 'UTF-8');

        return match (true) {
            preg_match('/\b(r\s*\d+|ruang kelas|kelas)\b/u', $label) === 1 => ['Papan Tulis', 'Meja', 'Kursi', 'Lemari'],
            str_contains($label, 'aula') => ['Kursi', 'Meja', 'Speaker', 'Mikrofon'],
            str_contains($label, 'lab') || str_contains($label, 'laboratorium') => ['Meja Praktikum', 'Kursi', 'Peralatan Laboratorium', 'Wastafel'],
            str_contains($label, 'perpustakaan') => ['Rak Buku', 'Meja', 'Kursi', 'Komputer'],
            str_contains($label, 'kantin') => ['Meja', 'Kursi', 'Tempat Sampah'],
            str_contains($label, 'koperasi') => ['Rak Barang', 'Etalase', 'Meja', 'Kursi'],
            str_contains($label, 'ruang guru') || str_contains($label, 'kepala sekolah') || str_contains($label, 'kepsek') || str_contains($label, 'tata usaha') || str_contains($label, 'r. tu') || str_contains($label, 'bimbingan konseling') || str_contains($label, 'r. bk') => ['Meja', 'Kursi', 'Lemari', 'Komputer'],
            str_contains($label, 'uks') => ['Tempat Tidur Periksa', 'Kotak P3K', 'Lemari Obat'],
            str_contains($label, 'wc') || str_contains($label, 'toilet') => ['Toilet', 'Wastafel', 'Tempat Sampah'],
            str_contains($label, 'pos satpam') => ['Meja', 'Kursi', 'CCTV'],
            str_contains($label, 'gudang') => ['Rak Penyimpanan', 'Lemari'],
            str_contains($label, 'lapangan basket') => ['Ring Basket', 'Tiang Ring Basket'],
            str_contains($label, 'lapangan upacara') => ['Tiang Bendera', 'Pengeras Suara'],
            str_contains($label, 'parkir') => ['Marka Parkir', 'Rambu Parkir'],
            default => [],
        };
    }

    private function nullableText(mixed $value, int $limit): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        return mb_substr(trim($value), 0, $limit);
    }
}
