<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Account;
use App\Models\Provider;
use Illuminate\Support\Facades\Http;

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

        $maxRetries = (int) ($options['max_retries'] ?? 3);

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $t0 = microtime(true);
                $response = Http::timeout((int) ($options['timeout_seconds'] ?? 120))
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                    ])
                    ->post($url, $payload);
                $latencyMs = (int) round((microtime(true) - $t0) * 1000);

                if ($response->failed()) {
                    if ($attempt === $maxRetries) {
                        throw new \Exception('Image generation service is currently unavailable. Please try again in a few moments.');
                    }
                    sleep(min(2 * $attempt, 5));
                    continue;
                }

                $responseData = $response->json();
                $binary = $this->extractImageFromGenerateContent($responseData);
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

                if ($attempt === $maxRetries) {
                    throw new \Exception('Failed to generate image. Please try again.');
                }

                sleep(min(2 * $attempt, 5));
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                if ($attempt === $maxRetries) {
                    throw new \Exception('Unable to connect to image generation service. Please check your internet connection and try again.');
                }
                sleep(min(2 * $attempt, 5));
            }
        }

        throw new \Exception('Unable to generate image after multiple attempts. Please try again in a few moments.');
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
