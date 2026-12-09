<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\ImageGeneration\GeminiImageGenerator;
use App\Services\Ai\ImageGeneration\OpenAiImageGenerator;
use App\Services\Ai\ProviderError;
use App\Services\Ai\ProviderGate;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Image providers retry only what a retry can fix (5xx, rate limits), never a request that
 * timed out on our side (it may still be billed), and say when an account is out of credit.
 */
class ProviderErrorHandlingTest extends TestCase
{
    /** @var array<string, string|null> */
    private array $saved = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['OPENAI_API_KEY' => 'sk-test', 'GEMINI_API_KEY' => 'g-test'] as $name => $value) {
            $this->saved[$name] = $_SERVER[$name] ?? null;
            $_SERVER[$name] = $value;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            if ($value === null) {
                unset($_SERVER[$name]);
            } else {
                $_SERVER[$name] = $value;
            }
        }
        parent::tearDown();
    }

    public function test_classification_of_provider_answers(): void
    {
        $this->assertSame(ProviderError::CREDIT, ProviderError::fromResponse('gemini', 402, 'prepayment credits are depleted')->kind);
        $this->assertSame(ProviderError::CREDIT, ProviderError::fromResponse('openai', 429, '{"error":{"code":"insufficient_quota"}}')->kind);
        $this->assertSame(ProviderError::RATE_LIMIT, ProviderError::fromResponse('openai', 429, 'Rate limit reached for images per minute')->kind);
        $this->assertSame(ProviderError::AUTH, ProviderError::fromResponse('openai', 401, 'Incorrect API key')->kind);
        $this->assertSame(ProviderError::SERVER, ProviderError::fromResponse('openai', 503, 'overloaded')->kind);
        $this->assertSame(ProviderError::SAFETY, ProviderError::fromResponse('openai', 400, '{"error":{"code":"moderation_blocked"}}')->kind);
        $this->assertSame(ProviderError::CLIENT, ProviderError::fromResponse('openai', 400, 'Invalid size')->kind);

        $this->assertTrue(ProviderError::fromResponse('x', 503, '')->retryable());
        $this->assertTrue(ProviderError::fromResponse('x', 429, 'slow down')->retryable());
        $this->assertFalse(ProviderError::fromResponse('x', 402, '')->retryable());
        $this->assertFalse(ProviderError::fromResponse('x', 400, '')->retryable());
        $this->assertTrue(ProviderError::fromResponse('x', 402, '')->restsAccount());
        $this->assertFalse(ProviderError::fromResponse('x', 503, '')->restsAccount());
    }

    public function test_no_credit_is_not_retried(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['code' => 'insufficient_quota', 'message' => 'You exceeded your current quota']], 429)]);

        try {
            (new OpenAiImageGenerator)->generate('A ring', ['max_retries' => 3]);
            $this->fail('Expected a ProviderError');
        } catch (ProviderError $e) {
            $this->assertSame(ProviderError::CREDIT, $e->kind);
            $this->assertSame(429, $e->status);
        }
        Http::assertSentCount(1);
    }

    public function test_a_bad_request_is_not_retried(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Invalid size']], 400)]);

        $this->expectException(ProviderError::class);
        try {
            (new OpenAiImageGenerator)->generate('A ring', ['max_retries' => 3]);
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_a_server_error_is_retried_then_succeeds(): void
    {
        Http::fakeSequence('api.openai.com/*')
            ->push(['error' => ['message' => 'overloaded']], 503)
            ->push(['data' => [['b64_json' => base64_encode('png-bytes')]]]);

        $result = (new OpenAiImageGenerator)->generate('A ring', ['max_retries' => 3]);

        $this->assertSame('png-bytes', $result->imageBinary);
        Http::assertSentCount(2);
    }

    public function test_a_timed_out_request_is_never_sent_again(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            throw new ConnectionException('cURL error 28: Operation timed out after 45001 milliseconds');
        });

        try {
            (new GeminiImageGenerator)->generate('A ring', ['max_retries' => 3]);
            $this->fail('Expected a ProviderError');
        } catch (ProviderError $e) {
            $this->assertSame(ProviderError::TIMEOUT, $e->kind);
        }
        $this->assertSame(1, $calls);
    }

    public function test_quality_is_sent_when_configured(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('x')]]])]);

        (new OpenAiImageGenerator)->generate('A ring', ['quality' => 'medium', 'size' => '960x1280']);

        Http::assertSent(fn ($request) => $request['quality'] === 'medium' && $request['size'] === '960x1280');
    }

    public function test_out_of_time_means_no_call_at_all(): void
    {
        Http::fake();

        $this->expectException(ProviderError::class);
        try {
            (new OpenAiImageGenerator)->generate('A ring', ['deadline_at' => microtime(true) + 2]);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_the_gate_rests_an_account_and_opens_a_circuit_after_three_failures(): void
    {
        ProviderGate::markExhausted('account:7', 'gemini / image', 'credit');
        $this->assertTrue(ProviderGate::skip('account:7'));
        $this->assertFalse(ProviderGate::skip('account:8'));

        ProviderGate::failure('text:9', 'openai / gpt-4.1-mini');
        ProviderGate::failure('text:9', 'openai / gpt-4.1-mini');
        $this->assertFalse(ProviderGate::skip('text:9'));
        ProviderGate::failure('text:9', 'openai / gpt-4.1-mini');
        $this->assertTrue(ProviderGate::skip('text:9'));

        $states = array_column(ProviderGate::snapshot(), 'state', 'scope');
        $this->assertSame(['account:7' => 'exhausted', 'text:9' => 'open'], $states);
    }
}
