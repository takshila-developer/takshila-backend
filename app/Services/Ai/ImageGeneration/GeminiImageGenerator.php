<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Account;
use App\Models\Provider;
use App\Services\Ai\ProviderError;
use App\Services\Ai\RetryPolicy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GeminiImageGenerator implements ImageGeneratorInterface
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
                ->whereHas('provider', fn ($q) => $q->where('code', Provider::CODE_GEMINI))
                ->first();
            if ($account) {
                $apiKey = $account->getDecryptedCredential('api_key');
            }
        }

        if (empty($apiKey)) {
            $apiKey = $this->fallbackGeminiKeyFromEnv();
        }

        if (empty($apiKey)) {
            throw new \Exception('Google Gemini API key is not configured. Please contact support.');
        }

        if ($account) {
            $account->touchLastUsed();
        }

        $model = (string) ($options['model'] ?? 'gemini-3.1-flash-image-preview');
        $model = trim($model) !== '' ? $model : 'gemini-3.1-flash-image-preview';

        $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
        $url = "{$baseUrl}/{$model}:generateContent?key=" . urlencode($apiKey);
        $safeUrl = "{$baseUrl}/{$model}:generateContent";

        // Stage 6 refinement: an inline reference image, when present, must precede the text
        // instruction so Gemini grounds the edit on it instead of generating from scratch.
        $parts = [];
        $referenceImageBase64 = $options['reference_image_base64'] ?? null;
        if (is_string($referenceImageBase64) && $referenceImageBase64 !== '') {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $options['reference_image_mime'] ?? 'image/png',
                    'data' => $referenceImageBase64,
                ],
            ];
        }
        // A customer photo or sketch rides along as a second image. On a refine it
        // follows the current design; on a first generation it is the only image.
        $sketchImageBase64 = $options['sketch_image_base64'] ?? null;
        if (is_string($sketchImageBase64) && $sketchImageBase64 !== '') {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $options['sketch_image_mime'] ?? 'image/jpeg',
                    'data' => $sketchImageBase64,
                ],
            ];
        }
        $parts[] = ['text' => $prompt];

        $payload = [
            'contents' => [
                [
                    'parts' => $parts,
                ],
            ],
        ];

        $extra = $options['generation_config'] ?? $options['generationConfig'] ?? null;
        if (is_array($extra) && $extra !== []) {
            $payload['generationConfig'] = $extra;
        }

        $maxRetries = max(1, (int) ($options['max_retries'] ?? 3));
        $deadline = isset($options['deadline_at']) ? (float) $options['deadline_at'] : null;

        for ($attempt = 1; ; $attempt++) {
            $timeout = RetryPolicy::timeout((int) ($options['timeout_seconds'] ?? 120), $deadline);
            if ($timeout === null) {
                throw new ProviderError('Gemini image generation ran out of time.', ProviderError::TIMEOUT, null, 'gemini');
            }

            $t0 = microtime(true);
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                    ])
                    ->post($url, $payload);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                // A request we stopped waiting for may still be billed, so it is never sent again.
                if (RetryPolicy::isTimeout($e)) {
                    throw new ProviderError('Gemini image generation timed out.', ProviderError::TIMEOUT, null, 'gemini', $e);
                }
                if ($attempt < $maxRetries && RetryPolicy::pause($attempt, $deadline)) {
                    continue;
                }
                throw new ProviderError('Gemini could not be reached.', ProviderError::SERVER, null, 'gemini', $e);
            }
            $latencyMs = (int) round((microtime(true) - $t0) * 1000);

            if ($response->failed()) {
                $error = ProviderError::fromResponse('gemini', $response->status(), (string) $response->body());
                Log::error('Gemini image generation HTTP failure', [
                    'attempt' => $attempt,
                    'kind' => $error->kind,
                    'status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'model' => $model,
                    'response_body' => mb_substr((string) $response->body(), 0, 2000),
                ]);
                if ($error->retryable() && $attempt < $maxRetries && RetryPolicy::pause($attempt, $deadline)) {
                    continue;
                }
                throw $error;
            }

            $responseData = $response->json();
            $binary = is_array($responseData) ? $this->extractImageFromGenerateContent($responseData) : null;
            if ($binary !== null && $binary !== '') {
                $usage = is_array($responseData) ? ($responseData['usageMetadata'] ?? null) : null;
                $inputTokens = is_array($usage) && isset($usage['promptTokenCount']) ? (int) $usage['promptTokenCount'] : null;
                $outputTokens = is_array($usage) && isset($usage['candidatesTokenCount']) ? (int) $usage['candidatesTokenCount'] : null;
                $totalTokens = is_array($usage) && isset($usage['totalTokenCount']) ? (int) $usage['totalTokenCount'] : null;

                return new ImageGenerationResult(
                    provider: 'gemini',
                    model: $model,
                    imageUrl: '',
                    imageBinary: $binary,
                    request: [
                        'url' => $safeUrl,
                        'payload' => $payload,
                    ],
                    response: is_array($responseData) ? $responseData : null,
                    statusCode: $response->status(),
                    latencyMs: $latencyMs,
                    inputTokens: $inputTokens,
                    outputTokens: $outputTokens,
                    totalTokens: $totalTokens,
                );
            }

            $finish = strtoupper((string) data_get($responseData, 'candidates.0.finishReason', data_get($responseData, 'promptFeedback.blockReason', '')));
            if (preg_match('/SAFETY|PROHIBITED|BLOCK|RECITATION/', $finish) === 1) {
                throw new ProviderError("Gemini declined the request for safety ({$finish}).", ProviderError::SAFETY, $response->status(), 'gemini');
            }
            // A text-only answer now and then is normal for Gemini; one more try usually brings the image.
            if ($attempt < min(2, $maxRetries) && RetryPolicy::pause($attempt, $deadline)) {
                continue;
            }
            throw new ProviderError('Gemini returned no image.', ProviderError::EMPTY, $response->status(), 'gemini');
        }
    }

    /**
     * @param array<string, mixed> $json
     */
    private function extractImageFromGenerateContent(array $json): ?string
    {
        $candidates = $json['candidates'] ?? null;
        if (!is_array($candidates) || $candidates === []) {
            return null;
        }

        $candidate = $candidates[0] ?? null;
        if (!is_array($candidate)) {
            return null;
        }

        $content = $candidate['content'] ?? null;
        if (!is_array($content)) {
            return null;
        }

        $parts = $content['parts'] ?? null;
        if (!is_array($parts)) {
            return null;
        }

        foreach ($parts as $part) {
            if (!is_array($part)) {
                continue;
            }

            $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if (is_array($inline)) {
                $data = $inline['data'] ?? null;
                if (is_string($data) && $data !== '') {
                    $decoded = base64_decode($data, true);
                    if ($decoded !== false && $decoded !== '') {
                        return $decoded;
                    }
                }
            }
        }

        return null;
    }

    private function fallbackGeminiKeyFromEnv(): ?string
    {
        $key = trim((string) env('GEMINI_API_KEY', ''));

        return $key !== '' ? $key : null;
    }
}
