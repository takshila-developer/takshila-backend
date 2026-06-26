<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderStage extends Model
{
    public const TYPE_SYSTEM = 'system';

    public const TYPE_CUSTOM_PRODUCTION = 'custom_production';

    public const KEY_ORDER_CONFIRMED = 'order_confirmed';

    public const KEY_PRODUCT_APPROVAL = 'product_approved';

    public const KEY_FINAL_PRODUCT = 'final_product';

    public const KEY_PRODUCT_VERIFIED = 'product_verified';

    public const KEY_SHIPPING = 'shipping';

    public const KEY_DELIVERED = 'delivered';

    protected $fillable = [
        'order_item_id',
        'stage',
        'stage_type',
        'sort_order',
        'label',
        'status',
        'started_at',
        'completed_at',
        'is_active',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(OrderSubmission::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(OrderConversation::class, 'conversable_id')
            ->where('conversable_type', self::class);
    }

    public function isCustomProduction(): bool
    {
        return $this->stage_type === self::TYPE_CUSTOM_PRODUCTION
            || str_starts_with((string) $this->stage, 'production_');
    }

    public function systemKey(): string
    {
        return self::normalizeSystemKey($this->stage) ?? (string) $this->stage;
    }

    public function submissionType(): string
    {
        if ($this->isCustomProduction()) {
            return 'production_stage_'.$this->id;
        }

        return match ($this->systemKey()) {
            self::KEY_PRODUCT_APPROVAL => 'cad',
            self::KEY_FINAL_PRODUCT => 'final_product',
            self::KEY_PRODUCT_VERIFIED => 'product_verified',
            self::KEY_SHIPPING => 'shipping',
            self::KEY_DELIVERED => 'delivered',
            default => (string) $this->stage,
        };
    }

    public static function normalizeSystemKey(?string $key): ?string
    {
        return match ($key) {
            'order_placed' => self::KEY_ORDER_CONFIRMED,
            'cad_approved' => self::KEY_PRODUCT_APPROVAL,
            'product_approval' => self::KEY_PRODUCT_APPROVAL,
            'certification' => self::KEY_PRODUCT_VERIFIED,
            default => $key,
        };
    }

    /**
     * Legacy system stages removed from the universal flow (now custom production only).
     *
     * @return list<string>
     */
    public static function deprecatedSystemStageKeys(): array
    {
        return [
            'diamond_sourced',
            'ring_in_production',
            'in_production',
            'ring_status',
        ];
    }

    public static function isDeprecatedSystemStage(?string $key): bool
    {
        return in_array($key, self::deprecatedSystemStageKeys(), true);
    }
}
