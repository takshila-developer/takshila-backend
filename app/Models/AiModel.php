<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    public const TYPE_TEXT = 'text';
    public const TYPE_IMAGE = 'image';
    public const TYPE_VIDEO = 'video';

    protected $table = 'ai_models';

    protected $fillable = [
        'provider_id',
        'account_id',
        'name',
        'type',
        'config',
        'is_default',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_default' => 'boolean',
            'status' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * When account_id is null, use provider’s default (or first active) account.
     */
    public function resolveAccount(): ?Account
    {
        if ($this->account_id) {
            $acc = $this->relationLoaded('account') ? $this->account : $this->account()->first();
            if ($acc && $acc->status) {
                return $acc;
            }
        }

        return Account::query()
            ->where('provider_id', $this->provider_id)
            ->where('status', true)
            ->where('is_default', true)
            ->orderBy('id')
            ->first()
            ?? Account::query()
                ->where('provider_id', $this->provider_id)
                ->where('status', true)
                ->orderBy('id')
                ->first();
    }

    /**
     * Active image models in try order: default first, then others by id.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function imageGenerationCandidates(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->where('type', self::TYPE_IMAGE)
            ->where('status', true)
            ->with(['provider', 'account'])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    /**
     * Active text models in try order: default first, then others by id.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function textGenerationCandidates(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->where('type', self::TYPE_TEXT)
            ->where('status', true)
            ->with(['provider', 'account'])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    /**
     * Resolve which text model row to use: explicit id, else default active text model.
     */
    public static function resolveForTextGeneration(?int $id = null): ?self
    {
        $base = static::query()
            ->where('type', self::TYPE_TEXT)
            ->where('status', true)
            ->with(['provider', 'account']);

        if ($id !== null && $id > 0) {
            $m = (clone $base)->where('id', $id)->first();
            if ($m) {
                return $m;
            }
        }

        return (clone $base)
            ->where('is_default', true)
            ->orderBy('id')
            ->first()
            ?? (clone $base)->orderBy('id')->first();
    }

    /**
     * Resolve which image model row to use: explicit id, else default active image model.
     *
     * @deprecated Prefer imageGenerationCandidates() for automatic fallback.
     */
    public static function resolveForImageGeneration(?int $id): ?self
    {
        $base = static::query()
            ->where('type', self::TYPE_IMAGE)
            ->where('status', true)
            ->with(['provider', 'account']);

        if ($id !== null && $id > 0) {
            $m = (clone $base)->where('id', $id)->first();
            if ($m) {
                return $m;
            }
        }

        return static::query()
            ->where('type', self::TYPE_IMAGE)
            ->where('status', true)
            ->where('is_default', true)
            ->with(['provider', 'account'])
            ->orderBy('id')
            ->first();
    }
}
