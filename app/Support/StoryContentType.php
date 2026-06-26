<?php

namespace App\Support;

class StoryContentType
{
    /**
     * @return array<string, string> slug => label
     */
    public static function options(): array
    {
        return config('story_content_types.types', []);
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::options());
    }

    public static function default(): string
    {
        $default = (string) config('story_content_types.default', 'product_story');

        return in_array($default, self::keys(), true) ? $default : 'product_story';
    }

    public static function label(?string $key): string
    {
        if ($key && isset(self::options()[$key])) {
            return self::options()[$key];
        }

        return self::options()[self::default()] ?? 'Product story';
    }

    public static function normalize(?string $value): string
    {
        if ($value && in_array($value, self::keys(), true)) {
            return $value;
        }

        return self::default();
    }
}
