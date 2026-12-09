<?php

namespace App\Services\Design\Studio;

use App\Models\AiModel;
use App\Models\ApiUsage;
use App\Models\Provider;
use App\Services\Ai\ProviderError;
use App\Services\Ai\ProviderGate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The studio's one door to the text models already integrated and configured in the admin
 * (ai_models, type "text"). The default active model is tried first, then the other active
 * ones (OpenAI, or Gemini through its OpenAI-compatible endpoint), so a second provider can
 * stand in during an outage. Each call is short (8 s by default), a model that failed 3 times in
 * 2 minutes is skipped for 2 minutes, and an account out of credit is skipped for 10 minutes.
 * Every call is recorded in api_usages.
 */
class StudioTextModel
{
    private const OPENAI_CHAT_URL = 'https://api.openai.com/v1/chat/completions';

    private const GEMINI_CHAT_URL = 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions';

    private const MAX_TIMEOUT_SECONDS = 8;

    private ?int $timeoutCap = null;

    private ?int $onlyModelId = null;

    /** The same model door with a shorter limit per call (the direction plan uses 5 s). */
    public function withTimeout(int $seconds): static
    {
        $clone = clone $this;
        $clone->timeoutCap = max(2, $seconds);

        return $clone;
    }

    /** Only this ai_models row, active or not (used by studio:check-text-model). */
    public function only(int $aiModelId): static
    {
        $clone = clone $this;
        $clone->onlyModelId = $aiModelId;

        return $clone;
    }

    /**
     * One JSON-mode completion. Returns null when no usable model is configured or every model
     * failed, so the caller can fall back instead of showing the person an error.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, model: string}|null
     */
    public function completeJson(array $messages, int $maxTokens, string $kind): ?array
    {
        $providers = [];
        foreach ($this->candidates() as $aiModel) {
            $url = $this->endpointFor($aiModel);
            $provider = strtolower((string) $aiModel->provider?->code);
            // One model per provider: the fallback is another provider, not a weaker model on the same account.
            if ($url === null || isset($providers[$provider])) {
                continue;
            }
            $providers[$provider] = true;
            $scope = 'text:'.$aiModel->id;
            if (ProviderGate::skip($scope)) {
                continue;
            }
            $account = $aiModel->resolveAccount();
            $apiKey = $account?->getDecryptedCredential('api_key');
            if (! $apiKey || ($account && ProviderGate::skip('account:'.$account->id))) {
                continue;
            }

            $result = $this->call($aiModel, $account?->id, (string) $apiKey, $url, $scope, $messages, $maxTokens, $kind);
            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    /**
     * @return iterable<AiModel>
     */
    protected function candidates(): iterable
    {
        try {
            if ($this->onlyModelId !== null) {
                return AiModel::query()->with(['provider', 'account'])->whereKey($this->onlyModelId)->get();
            }

            return AiModel::textGenerationCandidates();
        } catch (\Throwable $e) {
            Log::warning('Studio text models could not be loaded', ['error' => $e->getMessage()]);

            return [];
        }
    }

    private function endpointFor(AiModel $aiModel): ?string
    {
        return match (strtolower((string) $aiModel->provider?->code)) {
            Provider::CODE_OPENAI => self::OPENAI_CHAT_URL,
            Provider::CODE_GEMINI, 'google' => self::GEMINI_CHAT_URL,
            default => null,
        };
    }

    private function timeoutFor(AiModel $aiModel): int
    {
        $config = is_array($aiModel->config) ? $aiModel->config : [];
        $default = (int) config('services.studio.text_timeout_seconds', self::MAX_TIMEOUT_SECONDS);
        $timeout = min((int) ($config['timeout_seconds'] ?? $default), $default, self::MAX_TIMEOUT_SECONDS);
        if ($this->timeoutCap !== null) {
            $timeout = min($timeout, $this->timeoutCap);
        }

        return max(2, $timeout);
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array{content: string, model: string}|null
     */
    private function call(AiModel $aiModel, ?int $accountId, string $apiKey, string $url, string $scope, array $messages, int $maxTokens, string $kind): ?array
    {
        $config = is_array($aiModel->config) ? $aiModel->config : [];
        $modelName = (string) ($config['model_name'] ?? $aiModel->name ?: 'gpt-4.1-mini');
        $timeout = $this->timeoutFor($aiModel);
        $provider = strtolower((string) $aiModel->provider?->code);
        $label = $provider.' / '.$modelName;
        $promptLength = array_sum(array_map(fn (array $m) => mb_strlen($m['content']), $messages));

        $started = microtime(true);
        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post($url, [
                    'model' => $modelName,
                    // Reading a brief is extraction, not creative writing: keep it steady.
                    'temperature' => 0.1,
                    'max_tokens' => $maxTokens,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Studio text model exception', ['model' => $label, 'timeout' => $timeout, 'error' => $e->getMessage()]);
            ProviderGate::failure($scope, $label, $e->getMessage());
            $this->recordUsage($aiModel, $accountId, false, null, $started, $modelName, $promptLength, null, $e->getMessage(), $kind, $url);

            return null;
        }

        $body = $response->json();
        $content = (string) data_get($body, 'choices.0.message.content', '');
        $this->recordUsage(
            $aiModel,
            $accountId,
            $response->successful() && $content !== '',
            $response->status(),
            $started,
            $modelName,
            $promptLength,
            is_array($body) ? $body : null,
            $response->successful() ? null : mb_substr((string) $response->body(), 0, 500),
            $kind,
            $url,
        );

        if (! $response->successful() || $content === '') {
            $error = $response->successful()
                ? null
                : ProviderError::fromResponse($provider, $response->status(), (string) $response->body());
            Log::warning('Studio text model failed', ['model' => $label, 'status' => $response->status(), 'kind' => $error?->kind]);
            if ($error !== null && $error->restsAccount() && $accountId !== null) {
                ProviderGate::markExhausted('account:'.$accountId, $label, $error->getMessage());
            } else {
                ProviderGate::failure($scope, $label, $error?->getMessage() ?? 'empty answer');
            }

            return null;
        }

        ProviderGate::success($scope);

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
        string $url = self::OPENAI_CHAT_URL,
    ): void {
        try {
            $usage = data_get($response, 'usage', []);
            $gemini = $url === self::GEMINI_CHAT_URL;
            ApiUsage::create([
                'user_id' => Auth::id(),
                'ai_model_id' => $aiModel->id,
                'account_id' => $accountId,
                'product_id' => null,
                'kind' => $kind,
                'endpoint' => $gemini ? 'gemini:/v1beta/openai/chat/completions' : 'openai:/v1/chat/completions',
                'provider_code' => $gemini ? Provider::CODE_GEMINI : Provider::CODE_OPENAI,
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
