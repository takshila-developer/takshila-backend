<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Credential extends Model
{
    protected $fillable = [
        'key_hash',
        'service',
        'name',
        'type',
        'status',
        'last_used_at',
        'value',
        'is_default',
    ];

    protected $casts = [
        'status' => 'boolean',
        'last_used_at' => 'datetime',
        'value' => 'array',
        'is_default' => 'boolean',
    ];

    public const TYPE_AI_MODEL = 'ai_model';
    public const TYPE_PAYMENT_GATEWAY = 'payment_gateway';

    /**
     * Active default credential used for image generation (and other AI flows that rely on “the” default model).
     * Exactly one row should be default per type=ai_model in admin; we take the first if multiple exist.
     */
    public static function getDefaultAiModelCredential(): ?self
    {
        return static::query()
            ->where('type', self::TYPE_AI_MODEL)
            ->where('status', true)
            ->where('is_default', true)
            ->orderBy('id')
            ->first();
    }

    /**
     * Resolve which ai_model credential to use: explicit id from client, else admin default.
     */
    public static function resolveAiModelForImageGeneration(?int $credentialId): ?self
    {
        if ($credentialId !== null && $credentialId > 0) {
            $cred = static::query()
                ->where('id', $credentialId)
                ->where('type', self::TYPE_AI_MODEL)
                ->where('status', true)
                ->first();
            if ($cred && !empty(trim((string) $cred->service))) {
                return $cred;
            }
        }

        return static::getDefaultAiModelCredential();
    }

    public const SERVICE_OPENAI = 'openai';
    public const SERVICE_GEMINI = 'gemini';
    /** Black Forest Labs FLUX (api.bfl.ai) */
    public const SERVICE_FLUX = 'flux';
    public const SERVICE_STRIPE = 'stripe';

    // Legacy services kept for backwards-compatibility with older data.
    public const SERVICE_STRIPE_SECRET = 'stripe_secret';
    public const SERVICE_STRIPE_PUBLISHABLE = 'stripe_publishable';

    private const VALUE_KEY_OPENAI_API_KEY = 'api_key';
    private const VALUE_KEY_GEMINI_API_KEY = 'api_key';
    private const VALUE_KEY_STRIPE_SECRET = 'secret_key';
    private const VALUE_KEY_STRIPE_PUBLISHABLE = 'publishable_key';

    /**
     * Get the active OpenAI API key from the credentials table.
     */
    public static function getOpenAiKey(): ?string
    {
        $credential = static::getOpenAiCredential();

        if (!$credential) {
            return null;
        }

        $apiKey = static::extractSecretValue($credential, self::VALUE_KEY_OPENAI_API_KEY);
        if (empty($apiKey)) {
            return null;
        }

        $credential->touchLastUsed();
        return $apiKey;
    }

    public static function getOpenAiCredential(?string $type = null, ?string $name = null): ?self
    {
        $type = $type !== null ? trim($type) : '';
        if ($type === '') {
            $type = self::TYPE_AI_MODEL;
        }

        $query = static::query()
            ->where('service', self::SERVICE_OPENAI)
            ->where('type', $type)
            ->where('status', true);

        if ($name !== null && trim($name) !== '') {
            $query->where('name', trim($name));
        }

        // Always prefer explicit default for this service+type.
        $default = (clone $query)->where('is_default', true)->orderBy('id')->first();
        if ($default) {
            return $default;
        }

        return $query->orderBy('id')->first();
    }

    public static function getGeminiCredential(?string $type = null, ?string $name = null): ?self
    {
        $type = $type !== null ? trim($type) : '';
        if ($type === '') {
            $type = self::TYPE_AI_MODEL;
        }

        $query = static::query()
            ->where('service', self::SERVICE_GEMINI)
            ->where('type', $type)
            ->where('status', true);

        if ($name !== null && trim($name) !== '') {
            $query->where('name', trim($name));
        }

        // Always prefer explicit default for this service+type.
        $default = (clone $query)->where('is_default', true)->orderBy('id')->first();
        if ($default) {
            return $default;
        }

        return $query->orderBy('id')->first();
    }

    public static function getGeminiKey(): ?string
    {
        $credential = static::getGeminiCredential();

        if (!$credential) {
            return null;
        }

        $key = static::extractSecretValue($credential, self::VALUE_KEY_GEMINI_API_KEY);
        if (empty($key)) {
            return null;
        }

        $credential->touchLastUsed();
        return $key;
    }

    public static function openAiApiKeyFromCredential(self $credential): ?string
    {
        if ($credential->service !== self::SERVICE_OPENAI) {
            return null;
        }

        return static::extractSecretValue($credential, self::VALUE_KEY_OPENAI_API_KEY);
    }

    public static function geminiApiKeyFromCredential(self $credential): ?string
    {
        $s = strtolower((string) $credential->service);
        if (!in_array($s, [self::SERVICE_GEMINI, 'google'], true)) {
            return null;
        }

        return static::extractSecretValue($credential, self::VALUE_KEY_GEMINI_API_KEY);
    }

    public static function fluxApiKeyFromCredential(self $credential): ?string
    {
        $s = strtolower((string) $credential->service);
        if (!in_array($s, [self::SERVICE_FLUX, 'bfl'], true)) {
            return null;
        }

        return static::extractSecretValue($credential, 'api_key');
    }

    /**
     * Get the active Stripe secret key from the credentials table.
     */
    public static function getStripeSecret(): ?string
    {
        $credential = static::getStripeAccount();
        if ($credential) {
            $secret = static::extractSecretValue($credential, self::VALUE_KEY_STRIPE_SECRET);
            if (!empty($secret)) {
                $credential->touchLastUsed();
                return $secret;
            }
        }

        // Fallback for legacy schema/service that stored secret in its own row.
        $legacy = static::where('service', self::SERVICE_STRIPE_SECRET)
            ->where('status', true)
            ->first();
        if (!$legacy) {
            return null;
        }

        $secret = static::extractSecretValue($legacy, self::VALUE_KEY_STRIPE_SECRET);
        if (empty($secret)) {
            return null;
        }

        $legacy->touchLastUsed();
        return $secret;
    }

    /**
     * Get the active Stripe publishable key from the credentials table.
     */
    public static function getStripePublishableKey(): ?string
    {
        $credential = static::getStripeAccount();
        if ($credential) {
            $key = static::extractSecretValue($credential, self::VALUE_KEY_STRIPE_PUBLISHABLE);
            if (!empty($key)) {
                $credential->touchLastUsed();
                return $key;
            }
        }

        // Fallback for legacy schema/service that stored publishable in its own row.
        $legacy = static::where('service', self::SERVICE_STRIPE_PUBLISHABLE)
            ->where('status', true)
            ->first();
        if (!$legacy) {
            return null;
        }

        $key = static::extractSecretValue($legacy, self::VALUE_KEY_STRIPE_PUBLISHABLE);
        if (empty($key)) {
            return null;
        }

        $legacy->touchLastUsed();
        return $key;
    }

    public static function getStripeAccount(?string $name = null): ?self
    {
        $query = static::where('service', self::SERVICE_STRIPE)
            ->where('status', true);

        // Prefer new schema rows (single-row per account) when available.
        $query->where(function ($q) {
            $q->whereNull('type')->orWhere('type', self::TYPE_PAYMENT_GATEWAY);
        });

        if ($name !== null && trim($name) !== '') {
            $query->where('name', trim($name));
        }

        return $query
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    private static function extractSecretValue(self $credential, string $valueKey): ?string
    {
        $value = $credential->value;

        // Backwards-compatibility for older schema where `value` was a plain string.
        if (is_string($value)) {
            $trimmed = trim($value);
            return $trimmed !== '' ? $trimmed : null;
        }

        if (!is_array($value)) {
            return null;
        }

        $encrypted = $value[$valueKey] ?? null;
        if (!is_string($encrypted) || trim($encrypted) === '') {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            // If decrypt fails (e.g. legacy plaintext stored inside JSON), fall back to raw.
            return $encrypted;
        }
    }

    /**
     * Update last_used_at timestamp.
     */
    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
