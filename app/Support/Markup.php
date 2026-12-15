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
            fn ($match) => preg_match(BlockRegistry::HREF_PATTERN, html_entity_decode($match[2], ENT_QUOTES))
                ? '<a href="'.$match[2].'">'.$match[1].'</a>'
                : $match[0],
            $escaped
        );

        return new HtmlString($escaped);
    }

    /** Every line break starts a new paragraph; blank lines are ignored. */
    public static function paragraphs(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R+/', (string) $text))));
    }

    /** The text with **bold**, *italic* and [label](href) markers removed, for excerpts and meta text. */
    public static function plain(?string $text): string
    {
        $plain = preg_replace('/\[([^\]]+?)\]\([^)\s]*\)/', '$1', (string) $text);
        $plain = preg_replace('/\*\*(.+?)\*\*/s', '$1', $plain);

        return preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '$1', $plain);
    }
}
