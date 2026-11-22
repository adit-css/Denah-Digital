<?php

namespace Tests\Feature;

use App\Models\Map;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Mockery;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiOpeningAnalyzeTest extends TestCase
{
    private string $fixtureRelativePath;

    private string $fixtureAbsolutePath;

    private ?string $cropFixturePath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\AdminMiddleware::class,
        ]);
        config(['logging.default' => 'null']);

        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('year')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('floor')->nullable();
            $table->decimal('x', 8, 4);
            $table->decimal('y', 8, 4);
            $table->decimal('width', 8, 4);
            $table->decimal('height', 8, 4);
        });

        Schema::create('walls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id');
            $table->foreignId('room_id')->nullable();
            $table->decimal('x1', 8, 4);
            $table->decimal('y1', 8, 4);
            $table->decimal('x2', 8, 4);
            $table->decimal('y2', 8, 4);
        });

        Schema::create('openings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id');
            $table->foreignId('room_id')->nullable();
            $table->foreignId('wall_id')->nullable();
            $table->decimal('x1', 8, 4);
            $table->decimal('y1', 8, 4);
            $table->decimal('x2', 8, 4);
            $table->decimal('y2', 8, 4);
            $table->string('type');
            $table->string('side')->nullable();
            $table->string('swing')->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->text('reason')->nullable();
            $table->uuid('ai_batch_id')->nullable();
            $table->timestamps();
        });

        $this->fixtureRelativePath = 'ai-opening-test-' . Str::uuid() . '.gif';
        $this->fixtureAbsolutePath = public_path($this->fixtureRelativePath);
        $fixtureContents = base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true);
        if ($fixtureContents === false || file_put_contents($this->fixtureAbsolutePath, $fixtureContents) === false) {
            throw new \RuntimeException('Tidak dapat membuat fixture gambar AI Opening.');
        }
    }

    protected function tearDown(): void
    {
        Sleep::fake(false);

        if (isset($this->fixtureAbsolutePath) && is_file($this->fixtureAbsolutePath)) {
            @unlink($this->fixtureAbsolutePath);
        }
        if ($this->cropFixturePath !== null && is_file($this->cropFixturePath)) {
            @unlink($this->cropFixturePath);
        }

        parent::tearDown();
    }

    public function test_analyze_reports_validation_diagnostics_and_keeps_response_contract(): void
    {
        $map = Map::create([
            'name' => 'Opening test map',
            'year' => '2026',
            'image' => $this->fixtureRelativePath,
            'is_active' => false,
        ]);

        $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
            'map_id' => $map->id,
            'name' => 'Room test',
            'x' => 10,
            'y' => 10,
            'width' => 80,
            'height' => 80,
        ]);

        $wallId = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
            'map_id' => $map->id,
            'room_id' => $roomId,
            'x1' => 10,
            'y1' => 90,
            'x2' => 90,
            'y2' => 90,
        ]);

        $candidate = static fn (
            int $candidateRoomId,
            int $candidateWallId,
            float $x,
            float $y,
            float $confidence = 0.9,
            mixed $width = 2,
            mixed $height = 0.5,
            mixed $reason = 'Visible door leaf at room edge',
            mixed $type = 'door',
            mixed $swing = 'none'
        ): array => [
            'room_id' => $candidateRoomId,
            'wall_id' => $candidateWallId,
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'type' => $type,
            'side' => 'bottom',
            'swing' => $swing,
            'confidence' => $confidence,
            'reason' => $reason,
        ];

        $providerOpenings = [
            $candidate($roomId, $wallId, 50, 90),
            $candidate($roomId, $wallId, 65, 90.5),
            $candidate($roomId, $wallId, 35, 90),
            $candidate($roomId, $wallId, 30, 92),
            $candidate($roomId, $wallId, 9, 90),
            $candidate($roomId, $wallId, 75, 90, 0.2),
            $candidate(999, $wallId, 40, 90),
            $candidate($roomId, 999, 45, 90),
            $candidate($roomId, $wallId, 50.05, 90),
            $candidate($roomId, $wallId, 80, 90, 0.9, 'INF', '1e999', ['invalid' => 'reason']),
            $candidate($roomId, $wallId, 85, 90, 0.9, 'NAN', ['invalid' => 'height'], (object) ['text' => 'invalid']),
            $candidate($roomId, $wallId, 88, 90, 0.9, 2, 0.5, 'Visible door leaf', ['invalid' => 'type'], 'in'),
            $candidate($roomId, $wallId, 83, 90, 0.9, 2, 0.5, 'Visible door leaf', 'opening', (object) ['invalid' => 'swing']),
        ];

        $this->assertSame('image/gif', File::mimeType($this->fixtureAbsolutePath));

        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode(['openings' => $providerOpenings]),
                    ],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'batch_id',
                'opening_count',
                'openings' => [[
                    'room_id', 'wall_id', 'x', 'y', 'width', 'height',
                    'type', 'side', 'swing', 'confidence', 'reason', 'ai_batch_id',
                    'evidence_type', 'evidence_description', 'evidence_x', 'evidence_y',
                    'visual_evidence_status', 'review_required', 'review_flags',
                ]],
                'coverage',
                'diagnostics' => [
                    'raw_candidates',
                    'processed_candidates',
                    'geometry_valid_candidates',
                    'deduplicated_candidates',
                    'final_candidates',
                    'provider_localized_evidence_candidates',
                    'pixel_verified_candidates',
                    'unverified_candidates',
                    'duplicate_candidates_merged',
                    'planned_areas',
                    'completed_areas',
                    'failed_areas',
                    'unattempted_areas',
                    'rejected',
                ],
            ])
            ->assertJsonPath('diagnostics.raw_candidates', 13)
            ->assertJsonPath('diagnostics.processed_candidates', 13)
            ->assertJsonPath('diagnostics.geometry_valid_candidates', 9)
            ->assertJsonPath('diagnostics.final_candidates', 7)
            ->assertJsonPath('diagnostics.rejected.candidate_too_far_from_wall', 1)
            ->assertJsonPath('diagnostics.rejected.projection_outside_wall', 1)
            ->assertJsonPath('diagnostics.rejected.low_confidence', 1)
            ->assertJsonPath('diagnostics.rejected.room_not_found', 1)
            ->assertJsonPath('diagnostics.rejected.wall_not_found', 1)
            ->assertJsonPath('diagnostics.rejected.duplicate_same_wall', 1)
            ->assertJsonPath('openings.3.width', 2)
            ->assertJsonPath('openings.3.height', 2)
            ->assertJsonPath('openings.3.reason', '')
            ->assertJsonPath('openings.4.width', 2)
            ->assertJsonPath('openings.4.height', 2)
            ->assertJsonPath('openings.4.reason', '')
            ->assertJsonPath('openings.5.type', 'door')
            ->assertJsonPath('openings.5.swing', 'in')
            ->assertJsonPath('openings.6.type', 'opening')
            ->assertJsonPath('openings.6.swing', 'none')
            ->assertJsonPath('openings.0.review_required', true)
            ->assertJsonPath('openings.0.review_flags.0', 'visual_evidence_missing_or_generic');

        Http::assertSentCount(1);
    }

    public function test_complete_single_area_groq_result_does_not_repeat_wall_batches(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(61);
        $groqCandidates = [];

        for ($i = 0; $i < 45; $i++) {
            $groqCandidates[] = $this->candidate($roomId, $wallIds[$i], 12 + ($i * 1.5), 90);
        }

        $geminiCandidates = [
            $this->candidate($roomId, $wallIds[0], 12.01, 90),
            $this->candidate($roomId, $wallIds[0], 12.5, 90),
        ];
        $groqSequence = Http::sequence();
        foreach (array_chunk($groqCandidates, 15) as $batchCandidates) {
            $groqSequence->push($this->groqResponse($batchCandidates));
        }
        $groqSequence->push([
            'error' => ['message' => 'tokens per day quota exhausted'],
        ], 429);

        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => $groqSequence,
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['openings' => $geminiCandidates]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 15)
            ->assertJsonPath('diagnostics.processed_candidates', 15)
            ->assertJsonPath('diagnostics.geometry_valid_candidates', 15)
            ->assertJsonPath('diagnostics.final_candidates', 15)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('coverage.status', 'provider_reported_gaps')
            ->assertJsonPath('opening_count', 15)
            ->assertJsonPath('openings.0.review_required', true)
            ->assertJsonMissingPath('openings.0._source_provider');

        $responseOpenings = $response->json('openings');
        $this->assertContains(12, array_column($responseOpenings, 'x'));
        $this->assertSame(1, Http::recorded()->count());
    }

    public function test_partial_groq_candidates_are_kept_when_gemini_returns_invalid_output(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $groqCandidates = [
            $this->candidate($roomId, $wallIds[0], 30, 90),
            $this->candidate($roomId, $wallIds[1], 40, 90),
        ];

        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push($this->groqResponse($groqCandidates))
                ->push(['error' => ['message' => 'tokens per day quota exhausted']], 429),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => 'not-json']]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 2)
            ->assertJsonPath('diagnostics.processed_candidates', 2)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('coverage.status', 'suspiciously_sparse_result')
            ->assertJsonPath('opening_count', 2);
    }

    public function test_partial_groq_candidates_are_kept_when_gemini_is_unavailable(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $groqCandidates = [
            $this->candidate($roomId, $wallIds[0], 30, 90),
            $this->candidate($roomId, $wallIds[1], 40, 90),
        ];
        $environmentState = [];
        foreach (['GEMINI_API_KEY', 'GOOGLE_API_KEY'] as $name) {
            $environmentState[$name] = [
                'env_exists' => array_key_exists($name, $_ENV),
                'env_value' => $_ENV[$name] ?? null,
                'server_exists' => array_key_exists($name, $_SERVER),
                'server_value' => $_SERVER[$name] ?? null,
                'process_value' => getenv($name),
            ];
            $_ENV[$name] = '';
            $_SERVER[$name] = '';
            putenv($name . '=');
        }
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => null]);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push($this->groqResponse($groqCandidates))
                ->push(['error' => ['message' => 'tokens per day quota exhausted']], 429),
        ]);

        try {
            $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));
        } finally {
            foreach ($environmentState as $name => $state) {
                if ($state['env_exists']) {
                    $_ENV[$name] = $state['env_value'];
                } else {
                    unset($_ENV[$name]);
                }
                if ($state['server_exists']) {
                    $_SERVER[$name] = $state['server_value'];
                } else {
                    unset($_SERVER[$name]);
                }
                $state['process_value'] === false
                    ? putenv($name)
                    : putenv($name . '=' . $state['process_value']);
            }
        }

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 2)
            ->assertJsonPath('diagnostics.processed_candidates', 2)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('coverage.status', 'suspiciously_sparse_result')
            ->assertJsonPath('opening_count', 2);

        Http::assertSentCount(1);
    }

    public function test_apply_response_contract_and_endpoint_storage_are_unchanged(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        $batchId = (string) Str::uuid();

        $response = $this->postJson(route('admin.maps.ai.openings.apply', $map), [
            'batch_id' => $batchId,
            'review_confirmed' => true,
            'openings' => [[
                'room_id' => $roomId,
                'wall_id' => $wallIds[0],
                'x' => 50,
                'y' => 90,
                'width' => 2,
                'height' => 0.5,
                'type' => 'door',
                'side' => 'bottom',
                'swing' => 'none',
                'confidence' => 0.9,
                'reason' => 'visible symbol',
            ]],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 1)
            ->assertJsonStructure(['success', 'message', 'count']);

        $this->assertDatabaseHas('openings', [
            'map_id' => $map->id,
            'room_id' => $roomId,
            'wall_id' => $wallIds[0],
            'x1' => 49,
            'x2' => 51,
            'y1' => 90,
            'y2' => 90,
            'ai_batch_id' => $batchId,
        ]);
    }

    public function test_provider_error_logs_include_safe_metadata_without_credentials(): void
    {
        Sleep::fake();
        [$map] = $this->createMapWithWalls(1);
        $groqSecret = 'gsk_fake_secret_value_123456789';
        $geminiSecret = 'gemini_fake_secret_value_987654321';
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Log::spy();

        Http::fake(function ($request) use ($groqSecret, $geminiSecret) {
            if (str_contains($request->url(), 'api.groq.com')) {
                return Http::response([
                    'error' => [
                        'message' => 'tokens per day limit; Authorization: Bearer ' . $groqSecret . ' ?key=groq-query-secret',
                        'code' => 'rate_limit_exceeded',
                        'type' => 'requests',
                    ],
                ], 429, [
                    'Retry-After' => '17',
                    'x-request-id' => 'groq-request-123',
                ]);
            }

            throw new ConnectionException(
                'cURL error 28: Operation timed out after 120003 ms for ?key=' . $geminiSecret .
                ' Authorization: Bearer gemini-bearer-secret'
            );
        });

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertStatus(500);
        $this->assertStringNotContainsString($groqSecret, $response->getContent());
        $this->assertStringNotContainsString('groq-query-secret', $response->getContent());
        $this->assertStringNotContainsString($geminiSecret, $response->getContent());
        $this->assertStringNotContainsString('gemini-bearer-secret', $response->getContent());
        Log::shouldHaveReceived('warning')
            ->with('AI OPENING GROQ BATCH FAILED', Mockery::on(function (array $context) use ($groqSecret): bool {
                $serialized = json_encode($context);

                return $context['http_status'] === 429
                    && $context['provider_error_code'] === 'rate_limit_exceeded'
                    && $context['provider_error_type'] === 'requests'
                    && $context['retry_after'] === '17'
                    && $context['provider_request_id'] === 'groq-request-123'
                    && is_int($context['request_duration_ms'])
                    && str_contains($context['error_message'], '[REDACTED]')
                    && !str_contains($serialized, $groqSecret)
                    && !str_contains($serialized, 'groq-query-secret')
                    && !str_contains($serialized, 'test-groq-key');
            }));
        Log::shouldHaveReceived('warning')
            ->with('AI OPENING GEMINI EXCEPTION', Mockery::on(function (array $context) use ($geminiSecret): bool {
                $serialized = json_encode($context);

                return $context['http_status'] === null
                    && $context['provider_error_code'] === null
                    && $context['provider_request_id'] === null
                    && is_int($context['request_duration_ms'])
                    && str_contains($context['error_message'], 'timed out')
                    && !str_contains($serialized, $geminiSecret)
                    && !str_contains($serialized, 'gemini-bearer-secret')
                    && !str_contains($serialized, 'test-gemini-key');
            }));
        Log::shouldHaveReceived('error')
            ->with('AI OPENING ANALYSIS ERROR', Mockery::on(function (array $context) use ($groqSecret, $geminiSecret): bool {
                $serialized = json_encode($context);

                return !str_contains($serialized, $groqSecret)
                    && !str_contains($serialized, $geminiSecret)
                    && !str_contains($serialized, 'groq-query-secret')
                    && !str_contains($serialized, 'gemini-bearer-secret')
                    && !str_contains($serialized, 'test-groq-key')
                    && !str_contains($serialized, 'test-gemini-key');
            }));

    }

    public function test_gemini_success_on_first_attempt_sends_only_one_request(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'openings' => $this->threeCandidates($roomId, $wallIds[0]),
                    ])]]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()->assertJsonPath('diagnostics.raw_candidates', 3);
        $this->assertProviderRequestCount('generativelanguage.googleapis.com', 1);
    }

    public function test_gemini_nested_json_and_null_room_id_are_normalized_from_unique_geometry(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => null, 'services.gemini.key' => 'test-gemini-key']);
        $candidate = $this->candidate($roomId, $wallIds[0], 30, 90);
        $candidate['room_id'] = null;
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse([])),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [
                        ['text' => '{"result":{"doors":'],
                        ['text' => json_encode([$candidate]) . '}}'],
                    ]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 1)
            ->assertJsonPath('diagnostics.room_id_missing_before_normalization', 1)
            ->assertJsonPath('diagnostics.room_id_missing_after_normalization', 0)
            ->assertJsonPath('diagnostics.room_ids_recovered', 1)
            ->assertJsonPath('diagnostics.wall_id_missing_before_normalization', 1)
            ->assertJsonPath('diagnostics.wall_id_missing_after_normalization', 0)
            ->assertJsonPath('diagnostics.wall_ids_recovered', 1)
            ->assertJsonPath('openings.0.room_id', $roomId)
            ->assertJsonPath('coverage.gemini.request_processed', true)
            ->assertJsonPath('coverage.gemini.scope', 'full_source_image_request_only');
        Http::assertSentCount(2);
    }

    public function test_groq_daily_quota_stops_remaining_crops_and_still_calls_gemini(): void
    {
        $image = imagecreatetruecolor(640, 360);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 20, 20, 20);
        imagefill($image, 0, 0, $white);
        imageline($image, 64, 36, 576, 36, $black);
        imageline($image, 64, 324, 576, 324, $black);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        $this->cropFixturePath = public_path('ai-opening-quota-' . Str::uuid() . '.png');
        file_put_contents($this->cropFixturePath, $png);
        $map = Map::create(['name' => 'Quota crop test', 'year' => '2026', 'image' => basename($this->cropFixturePath)]);
        $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
            'map_id' => $map->id, 'name' => 'Room', 'x' => 10, 'y' => 10, 'width' => 80, 'height' => 80,
        ]);
        \Illuminate\Support\Facades\DB::table('walls')->insert([
            'map_id' => $map->id, 'room_id' => $roomId, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90,
        ]);
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response([
                'error' => ['message' => 'TPD: Limit 200000, Used 196783, Requested 6167'],
            ], 429, ['Retry-After' => '1275']),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => '{"openings":[]}']]]]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('coverage.groq.stop_reason', 'daily_token_quota_exhausted')
            ->assertJsonPath('coverage.groq.quota.classification', 'daily_token_quota_exhausted')
            ->assertJsonPath('coverage.groq.quota.quota_limit', 200000)
            ->assertJsonPath('coverage.gemini.request_processed', true);
        $this->assertGreaterThan(0, $response->json('coverage.groq.unattempted_areas'));
        $this->assertSame(
            $response->json('coverage.groq.planned_areas'),
            $response->json('coverage.groq.completed_areas')
                + $response->json('coverage.groq.failed_areas')
                + $response->json('coverage.groq.unattempted_areas')
        );
        $this->assertSame(2, Http::recorded()->count());
        $this->assertProviderRequestCount('groq.com', 1);
        Http::assertSent(static fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_gemini_missing_wall_id_is_recovered_from_one_matching_room_edge(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        $candidate = $this->candidate($roomId, $wallIds[0], 30, 90);
        unset($candidate['wall_id']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse([])),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([$candidate])]]]]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.wall_id_missing_before_normalization', 1)
            ->assertJsonPath('diagnostics.wall_id_missing_after_normalization', 0)
            ->assertJsonPath('diagnostics.wall_ids_recovered', 1)
            ->assertJsonPath('openings.0.wall_id', $wallIds[0]);
    }

    public function test_gemini_timeout_then_success_retries_once_and_merges_groq_candidates(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $groqCandidates = $this->threeCandidates($roomId, $wallIds[0]);
        $geminiCandidates = [
            $this->candidate($roomId, $wallIds[0], 60, 90),
            $this->candidate($roomId, $wallIds[0], 70, 90),
            $this->candidate($roomId, $wallIds[0], 80, 90),
        ];
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Log::spy();
        $groqCalls = 0;
        $geminiCalls = 0;
        Http::fake(function ($request) use (&$groqCalls, &$geminiCalls, $roomId, $wallIds, $geminiCandidates) {
            if (str_contains($request->url(), 'api.groq.com')) {
                $groqCalls++;

                return $groqCalls === 1
                    ? Http::response($this->groqResponse(array_slice($this->threeCandidates($roomId, $wallIds[0]), 0, 2)))
                    : Http::response(['error' => ['message' => 'invalid request']], 400);
            }

            $geminiCalls++;
            if ($geminiCalls === 1) {
                throw new ConnectionException('cURL error 28: Operation timed out after 120003 ms ?key=gemini-secret');
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['openings' => $geminiCandidates])]]],
                ]],
            ]);
        });

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 5)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('coverage.status', 'provider_reported_gaps')
            ->assertJsonPath('opening_count', 5);
        $this->assertSame(2, $geminiCalls);
        Sleep::assertSequence([Sleep::for(2)->seconds()]);
        $this->assertSame([30, 40, 60, 70, 80], array_column($response->json('openings'), 'x'));
        Log::shouldHaveReceived('warning')
            ->with('AI OPENING GEMINI TIMEOUT RETRY', Mockery::on(function (array $context): bool {
                $serialized = json_encode($context);

                return $context['attempt'] === 1
                    && $context['next_attempt'] === 2
                    && $context['retry_delay_seconds'] === 2
                    && is_int($context['request_duration_ms'])
                    && !str_contains($serialized, 'gemini-secret')
                    && !str_contains($serialized, 'test-gemini-key');
            }));
        Log::shouldHaveReceived('info')
            ->with('AI OPENING GEMINI ATTEMPT RESPONSE RECEIVED', Mockery::on(function (array $context): bool {
                $serialized = json_encode($context);

                return $context['attempt'] === 2
                    && $context['http_status'] === 200
                    && is_int($context['request_duration_ms'])
                    && !str_contains($serialized, 'gemini-secret')
                    && !str_contains($serialized, 'test-gemini-key');
            }));
    }

    public function test_gemini_two_timeouts_fall_back_to_all_groq_partial_candidates(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $groqCandidates = array_slice($this->threeCandidates($roomId, $wallIds[0]), 0, 2);
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        $groqCalls = 0;
        $geminiCalls = 0;
        Http::fake(function ($request) use (&$groqCalls, &$geminiCalls, $groqCandidates) {
            if (str_contains($request->url(), 'api.groq.com')) {
                $groqCalls++;

                return $groqCalls === 1
                    ? Http::response($this->groqResponse($groqCandidates))
                    : Http::response(['error' => ['message' => 'invalid request']], 400);
            }

            $geminiCalls++;
            throw new ConnectionException('cURL error 28: Operation timed out after 120003 ms');
        });

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 2)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('coverage.status', 'suspiciously_sparse_result')
            ->assertJsonPath('opening_count', 2);
        $this->assertSame(2, $geminiCalls);
        $this->assertSame([30, 40], array_column($response->json('openings'), 'x'));
        Sleep::assertSequence([Sleep::for(2)->seconds()]);
    }

    public function test_gemini_non_timeout_connection_exception_is_not_retried(): void
    {
        [$map] = $this->createMapWithWalls(1);
        config(['services.groq.key' => null, 'services.gemini.key' => 'test-gemini-key']);
        $geminiCalls = 0;
        Http::fake([
            '*generativelanguage.googleapis.com/*' => static function () use (&$geminiCalls) {
                $geminiCalls++;
                throw new ConnectionException('Connection refused');
            },
        ]);

        $this->postJson(route('admin.maps.ai.openings.analyze', $map))->assertStatus(500);

        $this->assertSame(1, $geminiCalls);
    }

    public function test_gemini_http_5xx_keeps_existing_three_attempt_retry_policy(): void
    {
        Sleep::fake();
        [$map] = $this->createMapWithWalls(1);
        config(['services.groq.key' => null, 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'temporary failure']], 503)
                ->push(['error' => ['message' => 'temporary failure']], 503)
                ->push(['error' => ['message' => 'temporary failure']], 503),
        ]);

        $this->postJson(route('admin.maps.ai.openings.analyze', $map))->assertStatus(500);

        $this->assertProviderRequestCount('generativelanguage.googleapis.com', 3);
    }

    public function test_groq_retry_honors_valid_retry_after_header(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        $openings = $this->threeCandidates($roomId, $wallIds[0]);
        config(['services.groq.key' => 'test-key']);
        Log::spy();
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'ITPM: input tokens per minute limit']], 429, ['Retry-After' => '2'])
                ->push($this->groqResponse($openings)),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()->assertJsonPath('diagnostics.raw_candidates', 3);
        Http::assertSentCount(2);
        Sleep::assertSequence([Sleep::for(2000)->milliseconds()]);
        Log::shouldHaveReceived('warning')->with(
            'AI OPENING GROQ RATE LIMIT RETRY',
            Mockery::on(static fn (array $context): bool => $context['rate_limit_classification'] === 'itpm_limit')
        );
    }

    public function test_separate_openings_on_one_wall_are_preserved_and_close_predictions_are_flagged(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        $candidates = [
            $this->candidate($roomId, $wallIds[0], 65.5, 90),
            $this->candidate($roomId, $wallIds[0], 67.4, 90),
            $this->candidate($roomId, $wallIds[0], 68.5, 90),
            $this->candidate($roomId, $wallIds[0], 69.5, 90),
        ];
        $candidates[0]['reason'] = 'Visible GERBANG PINTU BARAT symbol';
        $candidates[1]['reason'] = 'Visible GERBANG PINTU BARAT symbol';
        $candidates[2]['reason'] = 'Visible GERBANG PINTU TIMUR symbol';
        $candidates[3]['reason'] = 'Visible GERBANG PINTU TIMUR symbol';
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => null]);
        Log::spy();
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse($candidates)),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 4)
            ->assertJsonPath('diagnostics.final_candidates', 4)
            ->assertJsonPath('diagnostics.review_required_candidates', 4)
            ->assertJsonPath('openings.0.review_required', true)
            ->assertJsonPath('openings.0.review_flags.1', 'reason_direction_conflicts_with_horizontal_position')
            ->assertJsonPath('openings.0.review_flags.2', 'nearby_same_wall_predictions_need_separate_visual_confirmation');
        $this->assertSame([65.5, 67.4, 68.5, 69.5], array_column($response->json('openings'), 'x'));
        Log::shouldHaveReceived('info')->with(
            'AI OPENING DETECTION COUNT',
            Mockery::on(static fn (array $context): bool => $context['batch_id'] === $response->json('batch_id'))
        );
    }

    public function test_overlapping_predictions_for_one_symbol_are_deduplicated_but_distinct_same_wall_openings_remain(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        $candidates = [
            $this->candidate($roomId, $wallIds[0], 30, 90),
            $this->candidate($roomId, $wallIds[0], 40, 90),
            $this->candidate($roomId, $wallIds[0], 50, 90),
            $this->candidate($roomId, $wallIds[0], 50.05, 90),
        ];
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => null]);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse($candidates)),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 4)
            ->assertJsonPath('diagnostics.final_candidates', 3)
            ->assertJsonPath('diagnostics.rejected.duplicate_same_wall', 1);
        $this->assertSame([30, 40, 50], array_column($response->json('openings'), 'x'));
    }

    public function test_openings_on_different_floors_survive_deduplication_at_equal_and_near_coordinates(): void
    {
        $map = Map::create(['name' => 'Stacked floor test', 'year' => '2026', 'image' => $this->fixtureRelativePath]);
        $roomIds = [];
        $wallIds = [];
        foreach (['LT.1', 'LT.2'] as $floor) {
            $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
                'map_id' => $map->id, 'name' => 'Room', 'floor' => $floor,
                'x' => 10, 'y' => 10, 'width' => 80, 'height' => 80,
            ]);
            $wallId = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
                'map_id' => $map->id, 'room_id' => $roomId,
                'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90,
            ]);
            $roomIds[] = $roomId;
            $wallIds[] = $wallId;
        }

        $candidates = [
            $this->candidate($roomIds[0], $wallIds[0], 40, 90),
            $this->candidate($roomIds[1], $wallIds[1], 40, 90),
            $this->candidate($roomIds[0], $wallIds[0], 50, 90),
            $this->candidate($roomIds[1], $wallIds[1], 50.05, 90),
            $this->candidate($roomIds[0], $wallIds[1], 60, 90),
        ];
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse($candidates)),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => '{"openings":[]}']]]]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 5)
            ->assertJsonPath('diagnostics.final_candidates', 4)
            ->assertJsonPath('diagnostics.rejected.duplicate_same_wall', 0)
            ->assertJsonPath('diagnostics.rejected.room_wall_mismatch', 1)
            ->assertJsonPath('openings.0.floor', 'LT.1')
            ->assertJsonPath('openings.1.floor', 'LT.2');
        $this->assertEquals([40.0, 40.0, 50.0, 50.05], array_column($response->json('openings'), 'x'));
        $this->assertSame([$roomIds[0], $roomIds[1], $roomIds[0], $roomIds[1]], array_column($response->json('openings'), 'room_id'));
        Http::assertSent(static function ($request): bool {
            if (!str_contains($request->url(), 'api.groq.com')) return false;
            $payload = json_encode($request->data());
            return str_contains($payload, 'LT.1') && str_contains($payload, 'LT.2');
        });
    }

    public function test_room_without_floor_is_not_assigned_one_from_its_image_position(): void
    {
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        $candidate = $this->candidate($roomId, $wallIds[0], 50, 90);
        config(['services.groq.key' => 'test-groq-key', 'services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::response($this->groqResponse([$candidate])),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => '{"openings":[]}']]]]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('openings.0.room_id', $roomId)
            ->assertJsonPath('openings.0.floor', null)
            ->assertJsonPath('openings.0.review_required', true)
            ->assertJsonPath('openings.0.review_flags.0', 'visual_evidence_missing_or_generic');
        $this->assertContains('room_floor_unknown_review_required', $response->json('openings.0.review_flags'));
    }

    public function test_groq_retry_uses_jittered_exponential_backoff_without_retry_after(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => 'test-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'rate limited']], 429)
                ->push($this->groqResponse($this->threeCandidates($roomId, $wallIds[0]))),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()->assertJsonPath('diagnostics.raw_candidates', 3);
        Http::assertSentCount(2);
        Sleep::assertSleptTimes(1);
        Sleep::assertSlept(static fn ($duration): bool =>
            $duration->totalMilliseconds >= 1000 && $duration->totalMilliseconds <= 1500
        );
    }

    public function test_groq_retries_itpm_429_using_retry_time_from_error_message(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => 'test-key']);
        Log::spy();
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push([
                    'error' => [
                        'message' => 'Rate limit reached for model qwen in organization test on input tokens per minute (ITPM): Limit 7000, Used 6873, Requested 4578. Please try again in 38.151428571s.',
                    ],
                ], 429)
                ->push($this->groqResponse($this->threeCandidates($roomId, $wallIds[0]))),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 3)
            ->assertJsonPath('coverage.groq.failed_batches', 0)
            ->assertJsonPath('coverage.groq.completed_batches', 1)
            ->assertJsonPath('coverage.groq.status', 'complete');

        Http::assertSentCount(2);
        Sleep::assertSequence([Sleep::for(39152)->milliseconds()]);
        Log::shouldHaveReceived('warning')->with(
            'AI OPENING GROQ RATE LIMIT RETRY',
            Mockery::on(static fn (array $context): bool =>
                $context['rate_limit_classification'] === 'itpm_limit'
                && $context['retry_after_source'] === 'provider_error_message'
                && $context['retry_after_ms'] === 39152
                && $context['global_cooldown_ms'] === 39152
                && $context['decision'] === 'retry_batch'
            )
        );
    }

    public function test_groq_retries_multiple_429_responses_then_keeps_successful_batch(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(1);
        config(['services.groq.key' => 'test-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'rate limited']], 429, ['Retry-After' => '0'])
                ->push(['error' => ['message' => 'rate limited again']], 429, ['Retry-After' => '0'])
                ->push($this->groqResponse($this->threeCandidates($roomId, $wallIds[0]))),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()->assertJsonPath('diagnostics.raw_candidates', 3);
        Http::assertSentCount(3);
        Sleep::assertNeverSlept();
    }

    public function test_exhausted_groq_429_attempts_mark_only_the_area_failed_and_use_gemini_fallback(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $nextBatchCandidates = $this->threeCandidates($roomId, $wallIds[20]);
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);

        $sequence = Http::sequence()
            ->push(['error' => ['message' => 'rate limited 1']], 429, ['Retry-After' => '0'])
            ->push(['error' => ['message' => 'rate limited 2']], 429, ['Retry-After' => '0'])
            ->push(['error' => ['message' => 'rate limited 3']], 429, ['Retry-After' => '0'])
            ->push($this->groqResponse($nextBatchCandidates));
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => $sequence,
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['openings' => []])]]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 0)
            ->assertJsonPath('coverage.groq.completed_batches', 0)
            ->assertJsonPath('coverage.groq.failed_batches', 1)
            ->assertJsonPath('coverage.groq.unattempted_batches', 0)
            ->assertJsonPath('coverage.groq.status', 'failed')
            ->assertJsonPath('coverage.status', 'partial_provider_scan')
            ->assertJsonPath('opening_count', 0);

        Http::assertSentCount(4);
        Sleep::assertNeverSlept();
        $this->assertSame([], $response->json('openings'));
    }

    public function test_groq_429_retry_after_keeps_global_cooldown_between_retries_for_an_area(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);
        Log::spy();

        $sequence = Http::sequence()
            ->push(['error' => ['message' => 'rate limited']], 429, ['Retry-After' => '15'])
            ->push(['error' => ['message' => 'rate limited']], 429, ['Retry-After' => '15'])
            ->push($this->groqResponse($this->threeCandidates($roomId, $wallIds[0])));

        Http::fake([
            '*groq.com/openai/v1/chat/completions' => $sequence,
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['openings' => []])]]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 3)
            ->assertJsonPath('coverage.groq.failed_batches', 0)
            ->assertJsonPath('coverage.groq.completed_batches', 1)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('opening_count', 3);

        Http::assertSentCount(3);
        Sleep::assertSequence([
            Sleep::for(15)->seconds(),
            Sleep::for(15)->seconds(),
        ]);
        $this->assertSame([30, 40, 50], array_column($response->json('openings'), 'x'));

        Log::shouldHaveReceived('warning')
            ->with('AI OPENING GROQ GLOBAL COOLDOWN WAIT', Mockery::on(static fn (array $context): bool =>
                $context['batch'] === 1
                && $context['scheduled_by_batch'] === 1
                && $context['crop_id'] === 'full-image-uncropped'
                && $context['cooldown_ms'] === 15000
                && $context['http_status'] === 429
                && $context['retry_after'] === '15'
                && is_int($context['request_duration_ms'])
            ));
    }

    public function test_groq_does_not_retry_non_429_area_failure_and_uses_gemini_fallback(): void
    {
        Sleep::fake();
        [$map, $roomId, $wallIds] = $this->createMapWithWalls(21);
        $nextBatchCandidates = $this->threeCandidates($roomId, $wallIds[20]);
        config(['services.groq.key' => 'test-key', 'services.gemini.key' => 'test-gemini-key']);

        $sequence = Http::sequence()
            ->push(['error' => ['message' => 'invalid request']], 400)
            ->push($this->groqResponse($nextBatchCandidates));
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => $sequence,
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['openings' => []])]]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.raw_candidates', 0)
            ->assertJsonPath('coverage.groq.failed_batches', 1)
            ->assertJsonPath('coverage.groq.completed_batches', 0)
            ->assertJsonPath('opening_count', 0);

        Http::assertSentCount(2);
        Sleep::assertNeverSlept();
    }

    public function test_crop_analysis_scans_spatial_areas_and_maps_local_candidates_to_source_coordinates(): void
    {
        $image = imagecreatetruecolor(640, 360);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 20, 20, 20);
        imagefill($image, 0, 0, $white);
        imageline($image, 64, 36, 576, 36, $black);
        imageline($image, 64, 324, 576, 324, $black);
        imagearc($image, 128, 36, 24, 24, 180, 270, $black);
        imagearc($image, 288, 36, 24, 24, 180, 270, $black);
        imagearc($image, 480, 36, 24, 24, 180, 270, $black);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        $this->cropFixturePath = public_path('ai-opening-crop-' . Str::uuid() . '.png');
        file_put_contents($this->cropFixturePath, $png);
        $relativePath = basename($this->cropFixturePath);
        $map = Map::create([
            'name' => 'Crop test map',
            'year' => '2026',
            'image' => $relativePath,
            'is_active' => false,
        ]);
        $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
            'map_id' => $map->id, 'name' => 'Room', 'x' => 10, 'y' => 10, 'width' => 80, 'height' => 80,
        ]);
        $topWallId = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
            'map_id' => $map->id, 'room_id' => $roomId, 'x1' => 10, 'y1' => 10, 'x2' => 90, 'y2' => 10,
        ]);
        \Illuminate\Support\Facades\DB::table('walls')->insert([
            'map_id' => $map->id, 'room_id' => $roomId, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90,
        ]);

        config(['services.groq.key' => 'fake-groq-key', 'services.gemini.key' => null]);
        $sequence = Http::sequence();
        foreach ([20.0, 45.0, 75.0] as $column => $globalX) {
            $sequence->push($this->groqResponse([
                $this->cropLocalCandidate($roomId, $topWallId, $globalX, 10.0, $column),
            ]));
        }
        $sequence->push($this->groqResponse([]));
        $sequence->push($this->groqResponse([]));
        $sequence->push($this->groqResponse([]));
        Http::fake(['*groq.com/openai/v1/chat/completions' => $sequence]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('opening_count', 3)
            ->assertJsonPath('diagnostics.planned_areas', 6)
            ->assertJsonPath('diagnostics.completed_areas', 6)
            ->assertJsonPath('diagnostics.failed_areas', 0)
            ->assertJsonPath('diagnostics.unverified_candidates', 3)
            ->assertJsonPath('diagnostics.pixel_verified_candidates', 0)
            ->assertJsonPath('coverage.groq.status', 'complete')
            ->assertJsonPath('openings.0.visual_evidence_status', 'provider_reported_localized')
            ->assertJsonPath('openings.0.review_required', true)
            ->assertJsonPath('openings.0.floor', null)
            ->assertJsonPath('openings.0.review_flags.0', 'room_floor_unknown_review_required');
        $this->assertContains('pixel_verification_unavailable', $response->json('openings.0.review_flags'));
        $this->assertEqualsWithDelta([20, 45, 75], array_column($response->json('openings'), 'x'), 0.01);
        Http::assertSentCount(6);
    }

    public function test_failed_crop_does_not_stop_remaining_areas_and_partial_groq_merges_with_gemini(): void
    {
        $image = imagecreatetruecolor(640, 360);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 20, 20, 20);
        imagefill($image, 0, 0, $white);
        imageline($image, 64, 36, 576, 36, $black);
        imageline($image, 64, 324, 576, 324, $black);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        $this->cropFixturePath = public_path('ai-opening-partial-crop-' . Str::uuid() . '.png');
        file_put_contents($this->cropFixturePath, $png);
        $map = Map::create(['name' => 'Partial crop test', 'year' => '2026', 'image' => basename($this->cropFixturePath)]);
        $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
            'map_id' => $map->id, 'name' => 'Room', 'x' => 10, 'y' => 10, 'width' => 80, 'height' => 80,
        ]);
        $topWallId = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
            'map_id' => $map->id, 'room_id' => $roomId, 'x1' => 10, 'y1' => 10, 'x2' => 90, 'y2' => 10,
        ]);
        $bottomWallId = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
            'map_id' => $map->id, 'room_id' => $roomId, 'x1' => 10, 'y1' => 90, 'x2' => 90, 'y2' => 90,
        ]);

        $geminiCandidate = $this->candidate($roomId, $bottomWallId, 60, 90);
        $geminiCandidate['evidence_type'] = 'gate_mark';
        $geminiCandidate['evidence_description'] = 'Two parallel gate bars cross the wall gap near the hinge';
        $geminiCandidate['evidence_x'] = 60;
        $geminiCandidate['evidence_y'] = 90;
        $geminiCandidate['type'] = 'gate';
        $geminiCandidate['reason'] = 'Two parallel gate bars cross the wall gap';
        $sequence = Http::sequence()
            ->push(['error' => ['message' => 'temporary crop rejection']], 400)
            ->push($this->groqResponse([$this->cropLocalCandidate($roomId, $topWallId, 45, 10, 1)]) )
            ->push($this->groqResponse([$this->cropLocalCandidate($roomId, $topWallId, 75, 10, 2)]) )
            ->push($this->groqResponse([$this->cropLocalCandidate($roomId, $bottomWallId, 20, 90, 0, 1)]) )
            ->push($this->groqResponse([]))
            ->push($this->groqResponse([]));

        config(['services.groq.key' => 'fake-groq-key', 'services.gemini.key' => 'fake-gemini-key']);
        Http::fake([
            '*groq.com/openai/v1/chat/completions' => $sequence,
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode(['openings' => [$geminiCandidate]])]]],
                ]],
            ]),
        ]);

        $response = $this->postJson(route('admin.maps.ai.openings.analyze', $map));

        $response->assertOk()
            ->assertJsonPath('diagnostics.planned_areas', 6)
            ->assertJsonPath('diagnostics.completed_areas', 5)
            ->assertJsonPath('diagnostics.failed_areas', 1)
            ->assertJsonPath('diagnostics.unattempted_areas', 0)
            ->assertJsonPath('coverage.groq.status', 'partial')
            ->assertJsonPath('coverage.status', 'partial_provider_scan')
            ->assertJsonPath('diagnostics.raw_candidates', 4)
            ->assertJsonPath('opening_count', 4);
        Http::assertSentCount(7);
        $this->assertSame([45, 75, 20, 60], array_column($response->json('openings'), 'x'));
    }

    private function createMapWithWalls(int $wallCount): array
    {
        $map = Map::create([
            'name' => 'Opening merge test map',
            'year' => '2026',
            'image' => $this->fixtureRelativePath,
            'is_active' => false,
        ]);
        $roomId = \Illuminate\Support\Facades\DB::table('rooms')->insertGetId([
            'map_id' => $map->id,
            'name' => 'Room test',
            'x' => 10,
            'y' => 10,
            'width' => 80,
            'height' => 80,
        ]);
        $wallIds = [];

        for ($i = 0; $i < $wallCount; $i++) {
            $wallIds[] = \Illuminate\Support\Facades\DB::table('walls')->insertGetId([
                'map_id' => $map->id,
                'room_id' => $roomId,
                'x1' => 10,
                'y1' => 90,
                'x2' => 90,
                'y2' => 90,
            ]);
        }

        return [$map, $roomId, $wallIds];
    }

    private function assertProviderRequestCount(string $hostFragment, int $expected): void
    {
        $count = Http::recorded(static fn ($request, $response): bool =>
            str_contains($request->url(), $hostFragment)
        )->count();

        $this->assertSame($expected, $count);
    }

    private function candidate(int $roomId, int $wallId, float $x, float $y): array
    {
        return [
            'room_id' => $roomId,
            'wall_id' => $wallId,
            'x' => $x,
            'y' => $y,
            'width' => 0.5,
            'height' => 0.5,
            'type' => 'door',
            'side' => 'bottom',
            'swing' => 'none',
            'confidence' => 0.9,
            'reason' => 'Visible door symbol',
        ];
    }

    private function groqResponse(array $openings): array
    {
        return [
            'choices' => [[
                'message' => ['content' => json_encode(['openings' => $openings])],
            ]],
        ];
    }

    private function threeCandidates(int $roomId, int $wallId): array
    {
        return [
            $this->candidate($roomId, $wallId, 30, 90),
            $this->candidate($roomId, $wallId, 40, 90),
            $this->candidate($roomId, $wallId, 50, 90),
        ];
    }

    private function cropLocalCandidate(int $roomId, int $wallId, float $globalX, float $globalY, int $column, int $row = 0): array
    {
        $sourceWidth = 640;
        $sourceHeight = 360;
        $leftPx = (int) floor(max(0.0, ($column / 3) - 0.035) * $sourceWidth);
        $rightPx = (int) ceil(min(1.0, (($column + 1) / 3) + 0.035) * $sourceWidth);
        $topPx = (int) floor(max(0.0, ($row / 2) - 0.045) * $sourceHeight);
        $bottomPx = (int) ceil(min(1.0, (($row + 1) / 2) + 0.045) * $sourceHeight);
        $leftPct = ($leftPx / $sourceWidth) * 100;
        $widthPct = (($rightPx - $leftPx) / $sourceWidth) * 100;
        $heightPct = (($bottomPx - $topPx) / $sourceHeight) * 100;
        $localX = (($globalX - $leftPct) / $widthPct) * 100;
        $localY = (($globalY - ($topPx / $sourceHeight * 100)) / $heightPct) * 100;

        return [
            'room_id' => $roomId, 'wall_id' => $wallId,
            'x' => $localX, 'y' => $localY,
            'width' => 4, 'height' => 1.5,
            'type' => 'door', 'side' => 'top', 'swing' => 'none',
            'confidence' => 0.85, 'reason' => 'Short curved door-leaf stroke at the wall gap',
            'evidence_type' => 'door_leaf',
            'evidence_description' => 'Short curved leaf stroke meets the gap beside the hinge',
            'evidence_x' => $localX, 'evidence_y' => $localY,
        ];
    }
}
