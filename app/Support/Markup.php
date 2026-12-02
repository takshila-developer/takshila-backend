<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class Markup
{
    public static function inline(?string $text): HtmlString
    {
        $escaped = e($text ?? '');
        $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped);
        $escaped = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $escaped);
        $escaped = preg_replace_callback(
            '/\[(.+?)\]\(((?:https?:\/\/|\/|#)[^\s)"\']+)\)/',
            fn ($match) => '<a href="'.$match[2].'">'.$match[1].'</a>',
            $escaped
        );

        return new HtmlString($escaped);
    }

    public static function paragraphs(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $text))));
    }
}
