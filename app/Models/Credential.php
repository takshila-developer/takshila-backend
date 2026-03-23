<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Credential extends Model
{
    protected $fillable = ['key_hash', 'service', 'name', 'value', 'status', 'last_used_at'];

    protected $casts = [
        'status' => 'boolean',
        'last_used_at' => 'datetime',
        'value' => 'encrypted',
    ];

    public const SERVICE_OPENAI = 'openai';
    public const SERVICE_STRIPE_SECRET = 'stripe_secret';
    public const SERVICE_STRIPE_PUBLISHABLE = 'stripe_publishable';

    /**
     * Get the active OpenAI API key from the credentials table.
     */
    public static function getOpenAiKey(): ?string
    {
        $credential = static::where('service', self::SERVICE_OPENAI)
            ->where('status', true)
            ->first();

        if (!$credential || empty($credential->value)) {
            return null;
        }

        $credential->touchLastUsed();
        return $credential->value;
    }

    /**
     * Get the active Stripe secret key from the credentials table.
     */
    public static function getStripeSecret(): ?string
    {
        $credential = static::where('service', self::SERVICE_STRIPE_SECRET)
            ->where('status', true)
            ->first();

        if (!$credential || empty($credential->value)) {
            return null;
        }

        $credential->touchLastUsed();
        return $credential->value;
    }

    /**
     * Get the active Stripe publishable key from the credentials table.
     */
    public static function getStripePublishableKey(): ?string
    {
        $credential = static::where('service', self::SERVICE_STRIPE_PUBLISHABLE)
            ->where('status', true)
            ->first();

        if (!$credential || empty($credential->value)) {
            return null;
        }

        $credential->touchLastUsed();
        return $credential->value;
    }

    /**
     * Update last_used_at timestamp.
     */
    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
