<?php

namespace App\Support;

use Illuminate\Support\Str;

class BlockRegistry
{
    public const TYPES = [
        'text' => 'Text',
        'highlight' => 'Highlighted text',
        'list' => 'Bullet points',
        'table' => 'Table',
        'faq' => 'FAQ',
    ];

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
            'highlight' => ['type' => 'highlight', 'variant' => 'quote', 'label' => '', 'body' => ''],
            'list' => ['type' => 'list', 'style' => 'bullets', 'title' => '', 'items' => [['title' => '', 'body' => '']]],
            'table' => ['type' => 'table', 'caption' => '', 'note' => '', 'columns' => ['', ''], 'rows' => [['', '']]],
            'faq' => ['type' => 'faq', 'title' => 'Frequently asked questions', 'items' => [['q' => '', 'a' => '']]],
        ];
    }

    public static function emptySection(): array
    {
        return ['title' => '', 'anchor' => '', 'show_heading' => true, 'numbered' => false, 'blocks' => []];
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
            $anchor = Str::slug($section['anchor'] ?? '') ?: Str::slug($title) ?: 'section-'.($index + 1);
            $baseAnchor = $anchor;
            $suffix = 2;
            while (in_array($anchor, $used, true)) {
                $anchor = $baseAnchor.'-'.$suffix++;
            }
            $used[] = $anchor;

            $blocks = collect($section['blocks'] ?? [])
                ->map(fn ($block) => is_array($block) ? self::normalizeBlock($block) : null)
                ->filter()
                ->values()
                ->all();

            if ($title === '' && $blocks === []) {
                continue;
            }

            $normalized[] = [
                'title' => $title,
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
                    'title' => self::cleanString($block['title'] ?? '', 120) ?: 'Frequently asked questions',
                    'items' => $items,
                ] : null;
        }

        return null;
    }

    private static function cleanString(mixed $value, int $maxLength): string
    {
        return Str::limit(trim(strip_tags((string) $value)), $maxLength, '');
    }
}
