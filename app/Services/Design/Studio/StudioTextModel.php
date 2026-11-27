<?php

namespace App\Services\Design\Studio;

use App\Models\AiModel;
use App\Models\ApiUsage;
use App\Models\Provider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The studio's one door to the text model that is already integrated and configured in the
 * admin (ai_models, type "text"). No provider, key or model is added here: the default active
 * text model and its account are resolved exactly as everywhere else, and every call is
 * recorded in api_usages.
 */
class StudioTextModel
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    /**
     * One JSON-mode completion. Returns null when no usable model is configured or the call
     * failed, so the caller can fall back instead of showing the person an error.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, model: string}|null
     */
    public function completeJson(array $messages, int $maxTokens, string $kind): ?array
    {
        $aiModel = AiModel::resolveForTextGeneration();
        if (! $aiModel) {
            return null;
        }

        if (strtolower((string) $aiModel->provider?->code) !== Provider::CODE_OPENAI) {
            Log::warning('Studio text model skipped: provider is not OpenAI-compatible', ['ai_model_id' => $aiModel->id]);

            return null;
        }

        $account = $aiModel->resolveAccount();
        $apiKey = $account?->getDecryptedCredential('api_key');
        if (! $apiKey) {
            return null;
        }

        $config = is_array($aiModel->config) ? $aiModel->config : [];
        $modelName = (string) ($config['model_name'] ?? $aiModel->name ?: 'gpt-4.1-mini');
        $timeout = max(5, min(25, (int) ($config['timeout_seconds'] ?? 25)));
        $promptLength = array_sum(array_map(fn (array $m) => mb_strlen($m['content']), $messages));

        $started = microtime(true);
        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post(self::OPENAI_CHAT_URL, [
                    'model' => $modelName,
                    // Reading a brief is extraction, not creative writing: keep it steady.
                    'temperature' => 0.1,
                    'max_tokens' => $maxTokens,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Studio text model exception', ['error' => $e->getMessage()]);
            $this->recordUsage($aiModel, $account?->id, false, null, $started, $modelName, $promptLength, null, $e->getMessage(), $kind);

            return null;
        }

        $body = $response->json();
        $content = (string) data_get($body, 'choices.0.message.content', '');
        $this->recordUsage(
            $aiModel,
            $account?->id,
            $response->successful() && $content !== '',
            $response->status(),
            $started,
            $modelName,
            $promptLength,
            is_array($body) ? $body : null,
            $response->successful() ? null : mb_substr((string) $response->body(), 0, 500),
            $kind,
        );

        if (! $response->successful() || $content === '') {
            Log::warning('Studio text model failed', ['status' => $response->status()]);

            return null;
        }

        return ['content' => $content, 'model' => $modelName];
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    private function recordUsage(
        AiModel $aiModel,
        ?int $accountId,
        bool $success,
        ?int $statusCode,
        float $started,
        string $modelName,
        int $promptLength,
        ?array $response,
        ?string $errorMessage,
        string $kind,
    ): void {
        try {
            $usage = data_get($response, 'usage', []);
            ApiUsage::create([
                'user_id' => Auth::id(),
                'ai_model_id' => $aiModel->id,
                'account_id' => $accountId,
                'product_id' => null,
                'kind' => $kind,
                'endpoint' => 'openai:/v1/chat/completions',
                'provider_code' => Provider::CODE_OPENAI,
                'model_name' => $modelName,
                'prompt_length' => $promptLength,
                'images_count' => 0,
                'success' => $success,
                'status_code' => $statusCode,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'error_message' => $errorMessage,
                'request_json' => null,
                'response_json' => $success ? [
                    'id' => data_get($response, 'id'),
                    'model' => data_get($response, 'model'),
                ] : null,
                'input_tokens' => data_get($usage, 'prompt_tokens'),
                'output_tokens' => data_get($usage, 'completion_tokens'),
                'total_tokens' => data_get($usage, 'total_tokens'),
                'cost_usd' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record studio text usage', ['error' => $e->getMessage()]);
        }
    }
}
