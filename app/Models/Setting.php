<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key_name', 'value', 'type', 'group_name', 'status'];

    protected $casts = [
        'status' => 'boolean',
    ];

    public const KEY_IMAGE_PROMPT_TEMPLATE = 'image_generation_prompt_template';

    public const GROUP_IMAGE_GENERATION = 'image_generation';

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
}
