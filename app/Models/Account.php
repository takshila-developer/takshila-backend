<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Account extends Model
{
    protected $fillable = [
        'provider_id',
        'name',
        'credentials',
        'is_default',
        'status',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'array',
            'is_default' => 'boolean',
            'status' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function aiModels(): HasMany
    {
        return $this->hasMany(AiModel::class);
    }

    public function merchants(): HasMany
    {
        return $this->hasMany(Merchant::class);
    }

    /**
     * Decrypt credential values stored as encrypted strings in JSON.
     *
     * @return array<string, string>
     */
    public function getDecryptedCredentials(): array
    {
        $raw = $this->credentials;
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            if (!is_string($value) || trim($value) === '') {
                continue;
            }
            try {
                $out[$key] = Crypt::decryptString($value);
            } catch (\Throwable) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    public function getDecryptedCredential(string $key): ?string
    {
        $all = $this->getDecryptedCredentials();

        return isset($all[$key]) && is_string($all[$key]) && $all[$key] !== ''
            ? $all[$key]
            : null;
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $plainKeyValues
     * @return array<string, string>
     */
    public static function encryptCredentialsPayload(array $plainKeyValues): array
    {
        $encrypted = [];
        foreach ($plainKeyValues as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $encrypted[$key] = Crypt::encryptString((string) $value);
        }

        return $encrypted;
    }

    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    public static function getStripeSecret(): ?string
    {
        $provider = Provider::query()
            ->where('code', Provider::CODE_STRIPE)
            ->where('type', Provider::TYPE_PAYMENT)
            ->first();

        if (!$provider) {
            return null;
        }

        $account = static::query()
            ->where('provider_id', $provider->id)
            ->where('status', true)
            ->where('is_default', true)
            ->orderBy('id')
            ->first();

        if (!$account) {
            $account = static::query()
                ->where('provider_id', $provider->id)
                ->where('status', true)
                ->orderBy('id')
                ->first();
        }

        if (!$account) {
            return null;
        }

        $secret = $account->getDecryptedCredential('secret_key');
        if (!empty($secret)) {
            $account->touchLastUsed();
        }

        return $secret;
    }

    public static function getStripePublishableKey(): ?string
    {
        $provider = Provider::query()
            ->where('code', Provider::CODE_STRIPE)
            ->where('type', Provider::TYPE_PAYMENT)
            ->first();

        if (!$provider) {
            return null;
        }

        $account = static::query()
            ->where('provider_id', $provider->id)
            ->where('status', true)
            ->where('is_default', true)
            ->orderBy('id')
            ->first();

        if (!$account) {
            $account = static::query()
                ->where('provider_id', $provider->id)
                ->where('status', true)
                ->orderBy('id')
                ->first();
        }

        if (!$account) {
            return null;
        }

        $key = $account->getDecryptedCredential('publishable_key');
        if (!empty($key)) {
            $account->touchLastUsed();
        }

        return $key;
    }
}
