<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Account;
use App\Models\Provider;
use App\Services\Ai\ProviderError;
use App\Services\Ai\RetryPolicy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class OpenAiImageGenerator implements ImageGeneratorInterface
{
    public function generate(string $prompt, array $options = []): ImageGenerationResult
    {
        $accountId = (int) ($options['account_id'] ?? 0);
        $apiKey = null;
        $account = null;

        if ($accountId > 0) {
            $account = Account::query()
                ->where('id', $accountId)
                ->where('status', true)
                ->whereHas('provider', fn ($q) => $q->where('code', Provider::CODE_OPENAI))
                ->first();
            if ($account) {
                $apiKey = trim((string) ($account->getDecryptedCredential('api_key') ?? ''));
                if ($apiKey === '') {
                    $apiKey = null;
                }
            }
        }

        if (empty($apiKey)) {
            $apiKey = $this->fallbackOpenAiKeyFromEnv();
        }

        if (empty($apiKey)) {
            throw new \Exception('OpenAI API key is not configured. Please contact support.');
        }

        $apiKey = trim($apiKey);

        if ($account) {
            $account->touchLastUsed();
        }

        $model = (string) ($options['model'] ?? 'gpt-image-2');

        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'size' => (string) ($options['size'] ?? '1024x1024'),
            'n' => (int) ($options['n'] ?? 1),
        ];
        $quality = trim((string) ($options['quality'] ?? ''));
        if (in_array($quality, ['low', 'medium', 'high', 'auto'], true)) {
            $payload['quality'] = $quality;
        }

        // With input images (the design being edited, a customer sketch) the result must follow them.
        $images = [];
        foreach (['reference' => 'image/png', 'sketch' => 'image/jpeg'] as $kind => $defaultMime) {
            $base64 = $options["{$kind}_image_base64"] ?? null;
            if (is_string($base64) && $base64 !== '') {
                $images[] = ['image_url' => 'data:'.($options["{$kind}_image_mime"] ?? $defaultMime).';base64,'.$base64];
            }
        }
        $apiUrl = 'https://api.openai.com/v1/images/generations';
        if ($images !== []) {
            $apiUrl = 'https://api.openai.com/v1/images/edits';
            $payload['images'] = $images;
        }

        $maxRetries = max(1, (int) ($options['max_retries'] ?? 3));
        $deadline = isset($options['deadline_at']) ? (float) $options['deadline_at'] : null;

        for ($attempt = 1; ; $attempt++) {
            $timeout = RetryPolicy::timeout((int) ($options['timeout_seconds'] ?? 90), $deadline);
            if ($timeout === null) {
                throw new ProviderError('OpenAI image generation ran out of time.', ProviderError::TIMEOUT, null, 'openai');
            }

            $t0 = microtime(true);
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => "Bearer {$apiKey}",
                    ])
                    ->post($apiUrl, $payload);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('OpenAI image generation connection failure', [
                    'attempt' => $attempt,
                    'model' => $model,
                    'url' => $apiUrl,
                    'timeout' => $timeout,
                    'message' => $e->getMessage(),
                ]);
                // A request we stopped waiting for may still be billed, so it is never sent again.
                if (RetryPolicy::isTimeout($e)) {
                    throw new ProviderError('OpenAI image generation timed out.', ProviderError::TIMEOUT, null, 'openai', $e);
                }
                if ($attempt < $maxRetries && RetryPolicy::pause($attempt, $deadline)) {
                    continue;
                }
                throw new ProviderError('OpenAI could not be reached.', ProviderError::SERVER, null, 'openai', $e);
            }
            $latencyMs = (int) round((microtime(true) - $t0) * 1000);

            if ($response->failed()) {
                $status = $response->status();
                $body = (string) $response->body();
                $error = ProviderError::fromResponse('openai', $status, $body);
                if (mb_strlen($body) > 8000) {
                    $body = mb_substr($body, 0, 8000).'… [truncated]';
                }
                $json = null;
                try {
                    $tmp = $response->json();
                    $json = is_array($tmp) ? $tmp : null;
                } catch (\Throwable) {
                    $json = null;
                }

                Log::error('OpenAI image generation HTTP failure', [
                    'attempt' => $attempt,
                    'kind' => $error->kind,
                    'status' => $status,
                    'latency_ms' => $latencyMs,
                    'model' => $model,
                    'url' => $apiUrl,
                    // Avoid logging secrets. Payload includes prompt, which is useful for reproducing.
                    'payload' => array_diff_key($payload, ['images' => true]) + ['images_count' => count($images)],
                    'response_json' => $json,
                    'response_body' => $body,
                ]);

                if ($error->retryable() && $attempt < $maxRetries && RetryPolicy::pause($attempt, $deadline)) {
                    continue;
                }
                throw $error;
            }

            $responseData = $response->json();
            $dataItem = is_array($responseData['data'][0] ?? null) ? $responseData['data'][0] : null;

            $imageBinary = null;
            $imageUrl = null;

            if ($dataItem !== null) {
                $b64 = $dataItem['b64_json'] ?? null;
                if (is_string($b64) && trim($b64) !== '') {
                    $decoded = base64_decode($b64, true);
                    if (is_string($decoded) && $decoded !== '') {
                        $imageBinary = $decoded;
                    }
                }

                if ($imageBinary === null) {
                    $url = $dataItem['url'] ?? null;
                    if (is_string($url) && trim($url) !== '') {
                        $imageUrl = $url;
                    }
                }
            }

            if ($imageBinary === null && ($imageUrl === null || trim($imageUrl) === '')) {
                throw new ProviderError('OpenAI returned no image.', ProviderError::EMPTY, $response->status(), 'openai');
            }

            $usage = is_array($responseData['usage'] ?? null) ? $responseData['usage'] : [];

            $this->recordOpenAiMonitoring(
                $model,
                isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : 0,
                isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : 0,
                $latencyMs,
            );

            return new ImageGenerationResult(
                provider: 'openai',
                model: $model,
                imageUrl: $imageUrl ?? '',
                imageBinary: $imageBinary,
                request: [
                    'url' => $apiUrl,
                    'payload' => $payload,
                ],
                response: is_array($responseData) ? $responseData : null,
                statusCode: $response->status(),
                latencyMs: $latencyMs,
                inputTokens: isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : null,
                outputTokens: isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : null,
                totalTokens: isset($usage['total_tokens']) ? (int) $usage['total_tokens'] : null,
            );
        }
    }

    private function recordOpenAiMonitoring(string $model, int $tokensIn, int $tokensOut, int $latencyMs): void
    {
        try {
            if (! config('cloudwatch.enabled', false) || ! app()->bound(\App\Services\CloudWatch\MonitoringContext::class)) {
                return;
            }

            app(\App\Services\CloudWatch\MonitoringContext::class)->recordOpenAiCall(
                model: $model,
                tokensIn: $tokensIn,
                tokensOut: $tokensOut,
                durationMs: (float) $latencyMs,
            );
        } catch (\Throwable) {
            // Monitoring must not affect image generation.
        }
    }

    private function fallbackOpenAiKeyFromEnv(): ?string
    {
        $key = trim((string) env('OPENAI_API_KEY', ''));

        return $key !== '' ? $key : null;
    }
}
