<?php

namespace App\Support;

use Illuminate\Support\Str;

class BlockRegistry
{
    public const TYPES = [
        'text' => 'Text',
        'image' => 'Image',
        'highlight' => 'Highlighted text',
        'list' => 'Bullet points',
        'table' => 'Table',
        'faq' => 'FAQ',
        'terms' => 'Terms used',
        'cta' => 'Right section CTA',
    ];

    public const TERMS_DEFAULT_TITLE = 'Terms used in this guide';

    /** A web address with a real host, a site path (/design-studio) or an in-page anchor (#faq). No spaces, no other schemes. */
    public const HREF_PATTERN = '/^(?:https?:\/\/[^\s\/?#.]+(?:\.[^\s\/?#.]+)+(?:[\/?#]\S*)?|\/(?!\/)\S*|#\S*)$/i';

    public const IMAGE_SRC_PATTERN = '/^(?:https?:\/\/[^\s\/?#]+\S*|\/(?!\/)\S*)$/i';

    public const LIST_STYLES = [
        'bullets' => 'Bullets',
        'numbered' => 'Numbered',
        'takeaways' => 'Key takeaways',
        'steps' => 'Steps',
    ];

    public static function defaults(): array
    {
        return [
            'text' => ['type' => 'text', 'body' => ''],
            'image' => ['type' => 'image', 'src' => '', 'alt' => '', 'caption' => ''],
            'highlight' => ['type' => 'highlight', 'variant' => 'quote', 'label' => '', 'body' => '', 'is_excerpt' => false],
            'list' => ['type' => 'list', 'style' => 'bullets', 'title' => '', 'items' => [['title' => '', 'body' => '']]],
            'table' => ['type' => 'table', 'caption' => '', 'note' => '', 'columns' => ['', ''], 'rows' => [['', '']]],
            'faq' => ['type' => 'faq', 'items' => [['q' => '', 'a' => '']]],
            'terms' => ['type' => 'terms', 'title' => self::TERMS_DEFAULT_TITLE, 'items' => [['term' => '', 'definition' => '']]],
            'cta' => ['type' => 'cta', 'title' => '', 'text' => '', 'button' => '', 'href' => ''],
        ];
    }

    public static function emptySection(): array
    {
        return ['type' => 'content', 'title' => '', 'label' => '', 'anchor' => '', 'show_heading' => true, 'numbered' => false, 'blocks' => []];
    }

    public static function normalizeSections(array $sections): array
    {
        $used = [];
        $normalized = [];

        foreach (array_values($sections) as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $title = self::cleanString($section['title'] ?? '', 200);
            $type = ($section['type'] ?? 'content') === 'cta' ? 'cta' : 'content';
            $anchor = Str::slug($section['anchor'] ?? '')
                ?: Str::slug($title)
                ?: ($type === 'cta' ? 'right-cta' : 'section-'.($index + 1));
            $baseAnchor = $anchor;
            $suffix = 2;
            while (in_array($anchor, $used, true)) {
                $anchor = $baseAnchor.'-'.$suffix++;
            }
            $used[] = $anchor;

            if ($type === 'cta') {
                $cta = self::normalizeBlock($section);
                if ($cta === null) {
                    continue;
                }

                if ($normalized === []) {
                    $normalized[] = [
                        'type' => 'content',
                        'title' => '',
                        'label' => '',
                        'anchor' => $anchor,
                        'show_heading' => false,
                        'numbered' => false,
                        'blocks' => [$cta],
                    ];
                } else {
                    $normalized[array_key_last($normalized)]['blocks'][] = $cta;
                }

                continue;
            }

            $blocks = [];
            foreach ($section['blocks'] ?? [] as $block) {
                $normalizedBlock = is_array($block) ? self::normalizeBlock($block) : null;
                if ($normalizedBlock === null) {
                    continue;
                }

                $blocks[] = $normalizedBlock;
            }

            if ($title === '' && $blocks === []) {
                continue;
            }

            $normalized[] = [
                'type' => 'content',
                'title' => $title,
                // Small label above the heading. Empty = automatic ("Question 01 of 03" or the title).
                'label' => self::cleanString($section['label'] ?? '', 120),
                'anchor' => $anchor,
                'show_heading' => filter_var($section['show_heading'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'numbered' => filter_var($section['numbered'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'blocks' => $blocks,
            ];
        }

        return $normalized;
    }

    private static function normalizeBlock(array $block): ?array
    {
        switch ($block['type'] ?? null) {
            case 'text':
                $body = self::cleanString($block['body'] ?? '', 20000);

                return $body === '' ? null : ['type' => 'text', 'body' => $body];

            case 'image':
                $src = self::cleanString($block['src'] ?? '', 2048);
                if (! preg_match(self::IMAGE_SRC_PATTERN, $src)) {
                    return null;
                }

                return [
                    'type' => 'image',
                    'src' => $src,
                    'alt' => self::cleanString($block['alt'] ?? '', 300),
                    'caption' => self::cleanString($block['caption'] ?? '', 200),
                ];

            case 'highlight':
                $body = self::cleanString($block['body'] ?? '', 5000);
                if ($body === '') {
                    return null;
                }

                return [
                    'type' => 'highlight',
                    'variant' => in_array($block['variant'] ?? '', ['box', 'quote'], true) ? $block['variant'] : 'quote',
                    'label' => self::cleanString($block['label'] ?? '', 80),
                    'body' => $body,
                    'is_excerpt' => ($block['variant'] ?? '') === 'box'
                        && filter_var($block['is_excerpt'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];

            case 'list':
                $style = array_key_exists($block['style'] ?? '', self::LIST_STYLES) ? $block['style'] : 'bullets';
                $items = collect($block['items'] ?? [])
                    ->filter(fn ($item) => is_array($item))
                    ->map(fn ($item) => [
                        'title' => self::cleanString($item['title'] ?? '', 200),
                        'body' => self::cleanString($item['body'] ?? '', 2000),
                    ])
                    ->filter(fn ($item) => $item['title'] !== '' || $item['body'] !== '')
                    ->values()
                    ->all();

                return $items ? [
                    'type' => 'list',
                    'style' => $style,
                    'title' => self::cleanString($block['title'] ?? '', 120),
                    'items' => $items,
                ] : null;

            case 'table':
                $columns = array_map(fn ($column) => self::cleanString($column, 120), array_values($block['columns'] ?? []));
                if ($columns === []) {
                    return null;
                }

                $rows = collect($block['rows'] ?? [])
                    ->filter(fn ($row) => is_array($row))
                    ->map(fn ($row) => collect(array_pad(array_slice(array_values($row), 0, count($columns)), count($columns), ''))
                        ->map(fn ($cell) => self::cleanString($cell, 500))
                        ->all())
                    ->filter(fn ($row) => implode('', $row) !== '')
                    ->values()
                    ->all();

                return $rows ? [
                    'type' => 'table',
                    'caption' => self::cleanString($block['caption'] ?? '', 200),
                    'note' => self::cleanString($block['note'] ?? '', 500),
                    'columns' => $columns,
                    'rows' => $rows,
                ] : null;

            case 'faq':
                $items = collect($block['items'] ?? [])
                    ->filter(fn ($item) => is_array($item))
                    ->map(fn ($item) => [
                        'q' => self::cleanString($item['q'] ?? '', 300),
                        'a' => self::cleanString($item['a'] ?? '', 3000),
                    ])
                    ->filter(fn ($item) => $item['q'] !== '' && $item['a'] !== '')
                    ->values()
                    ->all();

                return $items ? [
                    'type' => 'faq',
                    'items' => $items,
                ] : null;

            case 'terms':
                $items = collect($block['items'] ?? [])
                    ->filter(fn ($item) => is_array($item))
                    ->map(fn ($item) => [
                        'term' => self::cleanString($item['term'] ?? '', 200),
                        'definition' => self::cleanString($item['definition'] ?? '', 2000),
                    ])
                    ->filter(fn ($item) => $item['term'] !== '' && $item['definition'] !== '')
                    ->values()
                    ->all();

                return $items ? [
                    'type' => 'terms',
                    'title' => self::cleanString($block['title'] ?? '', 120) ?: self::TERMS_DEFAULT_TITLE,
                    'items' => $items,
                ] : null;

            case 'cta':
                $cta = [
                    'type' => 'cta',
                    'title' => self::cleanString($block['title'] ?? '', 200),
                    'text' => self::cleanString($block['text'] ?? '', 2000),
                    'button' => self::cleanString($block['button'] ?? '', 100),
                    'href' => self::cleanHref($block['href'] ?? ''),
                ];

                return $cta['title'] === '' && $cta['text'] === '' && $cta['button'] === '' && $cta['href'] === ''
                    ? null
                    : $cta;
        }

        return null;
    }

    private static function cleanString(mixed $value, int $maxLength): string
    {
        return Str::limit(trim(strip_tags((string) $value)), $maxLength, '');
    }

    private static function cleanHref(mixed $value): string
    {
        $href = self::cleanString($value, 2048);

        return preg_match(self::HREF_PATTERN, $href) ? $href : '';
    }
}
