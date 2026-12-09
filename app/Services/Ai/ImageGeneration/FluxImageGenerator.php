<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Account;
use App\Models\Provider;
use App\Services\Ai\ProviderError;
use App\Services\Ai\RetryPolicy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class FluxImageGenerator implements ImageGeneratorInterface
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
                ->whereHas('provider', fn ($q) => $q->where('code', Provider::CODE_FLUX))
                ->first();
            if ($account) {
                $apiKey = $account->getDecryptedCredential('api_key');
            }
        }

        if (empty($apiKey)) {
            $env = trim((string) env('BFL_API_KEY', ''));
            $apiKey = $env !== '' ? $env : null;
        }

        if (empty($apiKey)) {
            throw new \Exception('BFL / FLUX API key is not configured. Please contact support.');
        }

        if ($account) {
            $account->touchLastUsed();
        }

        $modelPath = trim((string) ($options['model'] ?? 'flux-2-pro-preview'), '/');
        if ($modelPath === '') {
            $modelPath = 'flux-2-pro-preview';
        }

        $baseUrl = rtrim((string) ($options['base_url'] ?? 'https://api.bfl.ai/v1'), '/');
        $submitUrl = $baseUrl . '/' . $modelPath;

        Log::info('FLUX API submit URL', [
            'submit_url' => $submitUrl,
            'model' => $modelPath,
            'account_id' => $accountId > 0 ? $accountId : null,
        ]);

        $width = (int) ($options['width'] ?? 1024);
        $height = (int) ($options['height'] ?? 1024);
        if ($width < 64) {
            $width = 1024;
        }
        if ($height < 64) {
            $height = 1024;
        }

        $pollIntervalSec = (float) ($options['poll_interval_seconds'] ?? 0.5);
        if ($pollIntervalSec < 0.2) {
            $pollIntervalSec = 0.5;
        }
        $maxPollSeconds = (int) ($options['max_poll_seconds'] ?? 300);
        if ($maxPollSeconds < 10) {
            $maxPollSeconds = 300;
        }

        $headers = [
            'accept' => 'application/json',
            'x-key' => $apiKey,
            'Content-Type' => 'application/json',
        ];
        $runDeadline = isset($options['deadline_at']) ? (float) $options['deadline_at'] : null;

        $submitTimeout = RetryPolicy::timeout((int) ($options['submit_timeout_seconds'] ?? 120), $runDeadline);
        if ($submitTimeout === null) {
            throw new ProviderError('FLUX image generation ran out of time.', ProviderError::TIMEOUT, null, 'flux');
        }

        $t0 = microtime(true);
        try {
            $response = Http::timeout($submitTimeout)
                ->withHeaders($headers)
                ->post($submitUrl, [
                    'prompt' => $prompt,
                    'width' => $width,
                    'height' => $height,
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new ProviderError('FLUX could not be reached.', RetryPolicy::isTimeout($e) ? ProviderError::TIMEOUT : ProviderError::SERVER, null, 'flux', $e);
        }
        $submitLatencyMs = (int) round((microtime(true) - $t0) * 1000);

        if ($response->failed()) {
            Log::warning('BFL submit failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw ProviderError::fromResponse('flux', $response->status(), (string) $response->body());
        }

        $submitJson = $response->json();
        $pollingUrl = $submitJson['polling_url'] ?? null;
        if (!is_string($pollingUrl) || trim($pollingUrl) === '') {
            throw new \Exception('FLUX did not return a polling URL. Please try again.');
        }

        Log::info('FLUX API polling URL', [
            'polling_url' => $pollingUrl,
            'request_id' => $submitJson['id'] ?? null,
        ]);

        $deadline = microtime(true) + $maxPollSeconds;
        if ($runDeadline !== null && $runDeadline > 0) {
            $deadline = min($deadline, $runDeadline);
        }
        $pollTimeout = (int) ($options['poll_timeout_seconds'] ?? 60);

        $lastPollLatencyMs = null;
        $lastPollJson = null;
        while (microtime(true) < $deadline) {
            usleep((int) round($pollIntervalSec * 1_000_000));

            $t1 = microtime(true);
            try {
                $poll = Http::timeout(max(1, min($pollTimeout, (int) ceil($deadline - microtime(true)))))
                    ->withHeaders([
                        'accept' => 'application/json',
                        'x-key' => $apiKey,
                    ])
                    ->get($pollingUrl);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('BFL poll connection failure', ['message' => $e->getMessage()]);
                continue;
            }
            $lastPollLatencyMs = (int) round((microtime(true) - $t1) * 1000);

            if ($poll->failed()) {
                Log::warning('BFL poll failed', ['status' => $poll->status(), 'body' => $poll->body()]);
                continue;
            }

            $pollJson = $poll->json();
            $lastPollJson = is_array($pollJson) ? $pollJson : null;
            $status = is_array($pollJson) ? ($pollJson['status'] ?? '') : '';

            if ($status === 'Ready') {
                $sample = $pollJson['result']['sample'] ?? null;
                if (!is_string($sample) || trim($sample) === '') {
                    throw new \Exception('FLUX returned no image URL. Please try again.');
                }

                return new ImageGenerationResult(
                    provider: 'flux',
                    model: $modelPath,
                    imageUrl: $sample,
                    imageBinary: null,
                    request: [
                        'submit_url' => $submitUrl,
                        'submit_payload' => [
                            'prompt' => $prompt,
                            'width' => $width,
                            'height' => $height,
                        ],
                        'polling_url' => $pollingUrl,
                    ],
                    response: [
                        'submit' => is_array($submitJson) ? $submitJson : null,
                        'poll' => $lastPollJson,
                    ],
                    statusCode: $poll->status(),
                    latencyMs: ($submitLatencyMs ?? 0) + ($lastPollLatencyMs ?? 0),
                );
            }

            if (in_array($status, ['Request Moderated', 'Content Moderated'], true)) {
                throw new ProviderError('FLUX declined the request for safety (moderated).', ProviderError::SAFETY, $poll->status(), 'flux');
            }

            if (in_array($status, ['Error', 'Failed'], true)) {
                $detail = is_array($pollJson) ? json_encode($pollJson) : (string) $poll->body();
                Log::warning('BFL generation failed', ['response' => $detail]);
                throw new ProviderError('FLUX image generation failed.', ProviderError::SERVER, $poll->status(), 'flux');
            }
        }

        throw new ProviderError('FLUX image generation timed out.', ProviderError::TIMEOUT, null, 'flux');
    }
}
