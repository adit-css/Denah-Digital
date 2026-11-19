<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\AiRoomInfoController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AiRoomInfoBatchingTest extends TestCase
{
    public function test_groq_output_token_limit_messages_trigger_adaptive_batch_splitting(): void
    {
        $controller = (new \ReflectionClass(AiRoomInfoController::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(AiRoomInfoController::class, 'isOutputTokenLimitFailure');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($controller, 'Groq HTTP 429: output tokens per minute (OTPM): Limit 1000, Requested 2137'));
        $this->assertTrue($method->invoke($controller, 'Request too large for model; expected output tokens exceed the enforced limit'));
        $this->assertFalse($method->invoke($controller, 'Groq HTTP 429: temporary rate limit, retry after 2 seconds'));
    }
}
