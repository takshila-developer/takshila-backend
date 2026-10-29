<?php

namespace App\Services\Design;

use App\Models\AiModel;
use App\Models\ApiUsage;
use App\Models\DesignMessage;
use App\Models\DesignSession;
use App\Models\Provider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DesignChatService
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
You are Takshila's jewellery design co-pilot inside Design Studio.
Your job is to help the user clarify a brief so we can generate design images.
Ask short counter-questions when the brief is thin (piece type, feeling/style, metal hints, occasion).
Keep replies concise (1–3 short sentences). Never claim an image was generated.
Never invent product prices or that a product was saved.
When the brief is rich enough to generate (piece + style/feeling or a clear descriptive prompt), set ready_to_generate to true.
Respond ONLY with valid JSON matching this shape:
{
  "reply": "string shown to the user",
  "piece_type": "Ring|Earrings|Necklace|Pendant|Bracelet|Cufflinks|Anklet|Brooch|Charm|null",
  "feeling": "Classic|Modern minimal|Vintage|Nature-inspired|Bold statement|null",
  "ready_to_generate": true|false,
  "suggested_chips": ["optional short chip labels"]
}
PROMPT;

    private const NAME_FALLBACK = ['The Heirloom', 'Eleanor', 'Aurelia'];

    private const NAME_SYSTEM_PROMPT = <<<'PROMPT'
You name fine jewellery pieces for Takshila Design Studio.
Given the design brief, piece type, feeling/style, and chosen direction, suggest exactly 3 short, elegant product names.
Rules:
- 1–3 words each (optional leading "The ")
- Evocative, wearable, not gimmicky or trademark-heavy
- Distinct from each other (mix classic given-name, poetic noun, and mood)
- No quotes, no numbering, no explanations
Respond ONLY with valid JSON: {"names":["Name One","Name Two","Name Three"]}
PROMPT;

    /**
     * Suggest 3 jewellery names for the current design session / selected direction.
     *
     * @return list<string>
     */
    public function suggestNames(DesignSession $session, ?\App\Models\DesignCandidate $candidate = null): array
    {
        $aiModel = AiModel::resolveForTextGeneration();
        if (! $aiModel) {
            return self::NAME_FALLBACK;
        }

        $account = $aiModel->resolveAccount();
        $apiKey = $account?->getDecryptedCredential('api_key');
        if (! $apiKey) {
            return self::NAME_FALLBACK;
        }

        $config = is_array($aiModel->config) ? $aiModel->config : [];
        $modelName = (string) ($config['model_name'] ?? $aiModel->name ?: 'gpt-4o-mini');
        $timeout = min(45, (int) ($config['timeout_seconds'] ?? 45));

        $direction = $candidate?->label
            ?: $candidate?->direction_key
            ?: 'selected direction';
        $brief = trim((string) ($session->brief_prompt ?: ''));
        $userPrompt = 'Suggest 3 names for this piece.'
            ."\nPiece type: ".($session->piece_type ?: 'jewellery')
            ."\nFeeling: ".($session->feeling ?: 'unspecified')
            ."\nDirection: {$direction}"
            ."\nBrief: ".($brief !== '' ? \Illuminate\Support\Str::limit($brief, 400) : 'none');

        $started = microtime(true);
        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $modelName,
                    'temperature' => 0.85,
                    'max_tokens' => 120,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => self::NAME_SYSTEM_PROMPT],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            $latencyMs = (int) round((microtime(true) - $started) * 1000);
            $body = $response->json();
            $content = (string) data_get($body, 'choices.0.message.content', '');

            $this->recordUsage(
                aiModel: $aiModel,
                accountId: $account?->id,
                success: $response->successful(),
                statusCode: $response->status(),
                latencyMs: $latencyMs,
                modelName: $modelName,
                promptLength: mb_strlen($userPrompt),
                response: is_array($body) ? $body : null,
                errorMessage: $response->successful() ? null : ($response->body() ?: 'Name suggest failed'),
                kind: 'design_name_suggest',
            );

            if (! $response->successful() || $content === '') {
                return self::NAME_FALLBACK;
            }

            return $this->normalizeNames($content);
        } catch (\Throwable $e) {
            Log::warning('Design name suggest exception', ['error' => $e->getMessage()]);

            return self::NAME_FALLBACK;
        }
    }

    /**
     * @return list<string>
     */
    private function normalizeNames(string $content): array
    {
        $decoded = json_decode($content, true);
        $raw = is_array($decoded) ? ($decoded['names'] ?? []) : [];
        if (! is_array($raw)) {
            return self::NAME_FALLBACK;
        }

        $names = [];
        foreach ($raw as $item) {
            if (! is_string($item)) {
                continue;
            }
            $name = trim(preg_replace('/\s+/', ' ', $item) ?? '');
            $name = trim($name, " \t\n\r\0\x0B\"'");
            if ($name === '' || mb_strlen($name) > 40) {
                continue;
            }
            if (! in_array($name, $names, true)) {
                $names[] = $name;
            }
            if (count($names) >= 3) {
                break;
            }
        }

        if (count($names) < 3) {
            foreach (self::NAME_FALLBACK as $fallback) {
                if (! in_array($fallback, $names, true)) {
                    $names[] = $fallback;
                }
                if (count($names) >= 3) {
                    break;
                }
            }
        }

        return array_slice($names, 0, 3);
    }

    /**
     * @param  list<DesignMessage>  $history
     * @return array{reply: string, piece_type: ?string, feeling: ?string, ready_to_generate: bool, suggested_chips: list<string>}
     */
    public function reply(DesignSession $session, string $userMessage, iterable $history = []): array
    {
        $aiModel = AiModel::resolveForTextGeneration();
        if (! $aiModel) {
            return $this->fallbackReply($userMessage, $session);
        }

        $account = $aiModel->resolveAccount();
        $apiKey = $account?->getDecryptedCredential('api_key');
        if (! $apiKey) {
            return $this->fallbackReply($userMessage, $session);
        }

        $config = is_array($aiModel->config) ? $aiModel->config : [];
        $modelName = (string) ($config['model_name'] ?? $aiModel->name ?: 'gpt-4o-mini');
        $timeout = (int) ($config['timeout_seconds'] ?? 60);

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            [
                'role' => 'system',
                'content' => 'Session context: piece_type='.($session->piece_type ?: 'unknown')
                    .'; feeling='.($session->feeling ?: 'unknown')
                    .'; product_type='.($session->product_type_slug ?: 'unknown')
                    .'; brief='.($session->brief_prompt ?: 'none'),
            ],
        ];

        foreach ($history as $msg) {
            if (! $msg instanceof DesignMessage) {
                continue;
            }
            if (! in_array($msg->role, [DesignMessage::ROLE_USER, DesignMessage::ROLE_ASSISTANT], true)) {
                continue;
            }
            $messages[] = [
                'role' => $msg->role === DesignMessage::ROLE_ASSISTANT ? 'assistant' : 'user',
                'content' => $msg->content,
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $started = microtime(true);
        try {
            $response = Http::withToken($apiKey)
                ->timeout($timeout)
                ->acceptJson()
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $modelName,
                    'temperature' => (float) ($config['temperature'] ?? 0.7),
                    'max_tokens' => (int) ($config['max_tokens'] ?? 600),
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                ]);

            $latencyMs = (int) round((microtime(true) - $started) * 1000);
            $body = $response->json();
            $content = (string) data_get($body, 'choices.0.message.content', '');

            $this->recordUsage(
                aiModel: $aiModel,
                accountId: $account?->id,
                success: $response->successful(),
                statusCode: $response->status(),
                latencyMs: $latencyMs,
                modelName: $modelName,
                promptLength: mb_strlen($userMessage),
                response: is_array($body) ? $body : null,
                errorMessage: $response->successful() ? null : ($response->body() ?: 'Chat request failed'),
            );

            if (! $response->successful() || $content === '') {
                Log::warning('Design chat LLM failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return $this->fallbackReply($userMessage, $session);
            }

            return $this->normalizeStructured($content, $userMessage, $session);
        } catch (\Throwable $e) {
            Log::warning('Design chat LLM exception', ['error' => $e->getMessage()]);

            return $this->fallbackReply($userMessage, $session);
        }
    }

    /**
     * @return array{reply: string, piece_type: ?string, feeling: ?string, ready_to_generate: bool, suggested_chips: list<string>}
     */
    private function normalizeStructured(string $content, string $userMessage, DesignSession $session): array
    {
        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return $this->fallbackReply($userMessage, $session);
        }

        $reply = trim((string) ($decoded['reply'] ?? ''));
        if ($reply === '') {
            $reply = 'Love where this is going. A couple of details would help me get closer.';
        }

        $piece = $decoded['piece_type'] ?? null;
        $feeling = $decoded['feeling'] ?? null;
        $ready = (bool) ($decoded['ready_to_generate'] ?? false);
        $chips = $decoded['suggested_chips'] ?? [];
        if (! is_array($chips)) {
            $chips = [];
        }
        $chips = array_values(array_filter(array_map(
            fn ($c) => is_string($c) ? trim($c) : '',
            $chips
        )));

        return [
            'reply' => $reply,
            'piece_type' => is_string($piece) && $piece !== '' && strtolower($piece) !== 'null' ? $piece : null,
            'feeling' => is_string($feeling) && $feeling !== '' && strtolower($feeling) !== 'null' ? $feeling : null,
            'ready_to_generate' => $ready || mb_strlen(trim($userMessage)) > 40,
            'suggested_chips' => array_slice($chips, 0, 6),
        ];
    }

    /**
     * @return array{reply: string, piece_type: ?string, feeling: ?string, ready_to_generate: bool, suggested_chips: list<string>}
     */
    private function fallbackReply(string $userMessage, DesignSession $session): array
    {
        $trimmed = trim($userMessage);
        $ready = mb_strlen($trimmed) >= 24;

        if ($ready) {
            return [
                'reply' => 'Got it — that is enough to generate directions. Hit Generate when you are ready.',
                'piece_type' => $session->piece_type,
                'feeling' => $session->feeling,
                'ready_to_generate' => true,
                'suggested_chips' => [],
            ];
        }

        return [
            'reply' => 'Love where this is going. What are we making, and what feeling should it have?',
            'piece_type' => $session->piece_type,
            'feeling' => $session->feeling,
            'ready_to_generate' => false,
            'suggested_chips' => ['Ring', 'Earrings', 'Classic', 'Modern minimal', 'Vintage'],
        ];
    }

    private function recordUsage(
        AiModel $aiModel,
        ?int $accountId,
        bool $success,
        ?int $statusCode,
        int $latencyMs,
        string $modelName,
        int $promptLength,
        ?array $response,
        ?string $errorMessage,
        string $kind = 'design_chat',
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
                'latency_ms' => $latencyMs,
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
            Log::warning('Failed to record design chat usage', ['error' => $e->getMessage()]);
        }
    }
}
