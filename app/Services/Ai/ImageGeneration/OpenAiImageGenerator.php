<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Account;
use App\Models\Provider;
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
                $apiKey = $account->getDecryptedCredential('api_key');
            }
        }

        if (empty($apiKey)) {
            $apiKey = $this->fallbackOpenAiKeyFromEnv();
        }

        if (empty($apiKey)) {
            throw new \Exception('OpenAI API key is not configured. Please contact support.');
        }

        if ($account) {
            $account->touchLastUsed();
        }

        $apiUrl = "https://api.openai.com/v1/images/generations";
        $model = (string) ($options['model'] ?? 'dall-e-3');

        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'size' => (string) ($options['size'] ?? '1024x1024'),
            'style' => (string) ($options['style'] ?? 'natural'),
            'quality' => (string) ($options['quality'] ?? 'hd'),
            'n' => (int) ($options['n'] ?? 1),
        ];

        $maxRetries = (int) ($options['max_retries'] ?? 3);

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $t0 = microtime(true);
                $response = Http::timeout((int) ($options['timeout_seconds'] ?? 90))
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => "Bearer {$apiKey}",
                    ])
                    ->post($apiUrl, $payload);
                $latencyMs = (int) round((microtime(true) - $t0) * 1000);

                if ($response->failed()) {
                    $status = $response->status();
                    $body = $response->body();
                    if (is_string($body) && mb_strlen($body) > 8000) {
                        $body = mb_substr($body, 0, 8000) . '… [truncated]';
                    }

                    $json = null;
                    try {
                        $tmp = $response->json();
                        $json = is_array($tmp) ? $tmp : null;
                    } catch (\Throwable $ignored) {
                        $json = null;
                    }

                    // Always log the real OpenAI error (status/body) for debugging.
                    Log::error('OpenAI image generation HTTP failure', [
                        'attempt' => $attempt,
                        'max_retries' => $maxRetries,
                        'status' => $status,
                        'latency_ms' => $latencyMs,
                        'model' => $model,
                        'url' => $apiUrl,
                        // Avoid logging secrets. Payload includes prompt, which is useful for reproducing.
                        'payload' => $payload,
                        'response_json' => $json,
                        'response_body' => $body,
                    ]);

                    if ($attempt === $maxRetries) {
                        throw new \Exception("Image generation service is currently unavailable. Please try again in a few moments.");
                    }

                    sleep(min(2 * $attempt, 5));
                    continue;
                }

                $responseData = $response->json();
                $imageUrl = $responseData['data'][0]['url'] ?? null;
                if (!is_string($imageUrl) || trim($imageUrl) === '') {
                    if ($attempt === $maxRetries) {
                        throw new \Exception("Failed to generate image. Please try again.");
                    }

                    sleep(min(2 * $attempt, 5));
                    continue;
                }

                return new ImageGenerationResult(
                    provider: 'openai',
                    model: $model,
                    imageUrl: $imageUrl,
                    imageBinary: null,
                    request: [
                        'url' => $apiUrl,
                        'payload' => $payload,
                    ],
                    response: is_array($responseData) ? $responseData : null,
                    statusCode: $response->status(),
                    latencyMs: $latencyMs,
                );
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('OpenAI image generation connection failure', [
                    'attempt' => $attempt,
                    'max_retries' => $maxRetries,
                    'model' => $model,
                    'url' => $apiUrl,
                    'message' => $e->getMessage(),
                ]);
                if ($attempt === $maxRetries) {
                    throw new \Exception("Unable to connect to image generation service. Please check your internet connection and try again.");
                }

                sleep(min(2 * $attempt, 5));
                continue;
            } catch (\Exception $e) {
                Log::error('OpenAI image generation unexpected exception', [
                    'attempt' => $attempt,
                    'max_retries' => $maxRetries,
                    'model' => $model,
                    'url' => $apiUrl,
                    'message' => $e->getMessage(),
                    'exception' => get_class($e),
                ]);
                if (
                    strpos($e->getMessage(), 'Image generation service') !== false ||
                    strpos($e->getMessage(), 'Unable to connect') !== false ||
                    strpos($e->getMessage(), 'Failed to generate') !== false
                ) {
                    if ($attempt === $maxRetries) {
                        throw $e;
                    }

                    sleep(min(2 * $attempt, 5));
                    continue;
                }

                if ($attempt === $maxRetries) {
                    if (
                        strpos($e->getMessage(), 'timeout') !== false ||
                        strpos($e->getMessage(), 'timed out') !== false ||
                        strpos($e->getMessage(), 'cURL error 28') !== false
                    ) {
                        throw new \Exception("Image generation is taking longer than expected. Please try again.");
                    }
                    throw new \Exception("Unable to generate image at this time. Please try again later.");
                }

                sleep(min(2 * $attempt, 5));
                continue;
            }
        }

        throw new \Exception("Unable to generate image after multiple attempts. Please try again in a few moments.");
    }

    private function fallbackOpenAiKeyFromEnv(): ?string
    {
        $key = trim((string) env('OPENAI_API_KEY', ''));

        return $key !== '' ? $key : null;
    }
}
