<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Credential;
use Illuminate\Support\Facades\Http;

final class GeminiImageGenerator implements ImageGeneratorInterface
{
    public function generate(string $prompt, array $options = []): ImageGenerationResult
    {
        $credentialId = (int) ($options['credential_id'] ?? 0);
        $apiKey = null;
        $credential = null;

        if ($credentialId > 0) {
            $credential = Credential::query()
                ->where('id', $credentialId)
                ->where('type', Credential::TYPE_AI_MODEL)
                ->where('status', true)
                ->first();
            if ($credential) {
                $apiKey = Credential::geminiApiKeyFromCredential($credential);
            }
        }

        if (empty($apiKey)) {
            $apiKey = Credential::getGeminiKey();
        }

        if (empty($apiKey)) {
            throw new \Exception('Google Gemini API key is not configured. Please contact support.');
        }

        if ($credential) {
            $credential->touchLastUsed();
        }

        $model = (string) ($options['model'] ?? 'gemini-3.1-flash-image-preview');
        $model = trim($model) !== '' ? $model : 'gemini-3.1-flash-image-preview';

        $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
        $url = "{$baseUrl}/{$model}:generateContent?key=" . urlencode($apiKey);

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt,
                        ],
                    ],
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
                $response = Http::timeout((int) ($options['timeout_seconds'] ?? 120))
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                    ])
                    ->post($url, $payload);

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
                    return new ImageGenerationResult(
                        provider: 'gemini',
                        model: $model,
                        imageUrl: '',
                        imageBinary: $binary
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
}
