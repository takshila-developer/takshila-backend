<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key_name', 'value', 'type', 'group_name', 'status'];

    protected $casts = [
        'status' => 'boolean',
    ];

    /** Fallback when no per-type template exists in settings (or legacy column). */
    public const KEY_IMAGE_PROMPT_TEMPLATE = 'image_generation_prompt_template';

    public const GROUP_IMAGE_GENERATION = 'image_generation';

    /**
     * Settings key for the image prompt template of a product type (stable slug).
     * Example: image_generation_prompt_template_ring
     */
    public static function imagePromptKeyForSlug(string $slug): string
    {
        return 'image_generation_prompt_template_' . $slug;
    }

    /**
     * Get a setting value by key. Returns null if not found or inactive.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $setting = static::where('key_name', $key)->where('status', true)->first();

        return $setting && $setting->value !== null ? $setting->value : $default;
    }

    /**
     * Set a setting value by key.
     */
    public static function set(string $key, ?string $value, string $type = 'string', ?string $group = null): self
    {
        return static::updateOrCreate(
            ['key_name' => $key],
            ['value' => $value, 'type' => $type, 'group_name' => $group, 'status' => true]
        );
    }

    public static function forget(string $key): void
    {
        static::query()->where('key_name', $key)->delete();
    }
}
