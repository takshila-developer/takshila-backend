<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    public const TYPE_AI = 'ai';
    public const TYPE_PAYMENT = 'payment';
    public const TYPE_MERCHANT = 'merchant';

    public const CODE_OPENAI = 'openai';
    public const CODE_GEMINI = 'gemini';
    public const CODE_FLUX = 'flux';
    public const CODE_STRIPE = 'stripe';

    protected $fillable = [
        'name',
        'type',
        'code',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function aiModels(): HasMany
    {
        return $this->hasMany(AiModel::class);
    }

    public function merchants(): HasMany
    {
        return $this->hasMany(Merchant::class);
    }

    public function isStripe(): bool
    {
        return $this->code === self::CODE_STRIPE;
    }
}
