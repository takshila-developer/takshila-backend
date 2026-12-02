<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    public const PLATFORM_CATEGORY = 'Platform';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_tags')
            ->withPivot('source')
            ->withTimestamps();
    }

    /**
     * Finds a tag by slug or creates it as an active platform tag; an existing tag keeps its category.
     */
    public static function firstOrCreatePlatform(string $name): self
    {
        $name = trim($name);

        return static::firstOrCreate(
            ['slug' => Str::slug($name, '')],
            ['name' => $name, 'category' => self::PLATFORM_CATEGORY, 'is_active' => true],
        );
    }
}
