<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductType extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'parent_id',
        'sort_order',
        'is_active',
        'image_prompt_template',
    ];

    /**
     * Resolve product type from image-generation / design-studio payload.
     */
    public static function resolveFromImageGenerationPayload(array $data, bool $defaultToRing = true): ?self
    {
        if (!empty($data['product_type_id'])) {
            $type = static::query()
                ->where('id', (int) $data['product_type_id'])
                ->where('is_active', true)
                ->first();
            if ($type) {
                return $type;
            }
        }

        if (!empty($data['product_type_slug'])) {
            $type = static::query()
                ->where('slug', (string) $data['product_type_slug'])
                ->where('is_active', true)
                ->first();
            if ($type) {
                return $type;
            }
        }

        if ($defaultToRing) {
            return static::query()->where('slug', 'ring')->first();
        }

        return null;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
