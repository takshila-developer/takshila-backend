<?php

namespace App\Support;

class BlogSectionRenderer
{
    public function render(array $sections): string
    {
        $numberedTotal = collect($sections)->where('numbered', true)->count();
        $numberedIndex = 0;
        $html = [];

        foreach ($sections as $section) {
            if (($section['type'] ?? 'content') === 'cta') {
                $html[] = $this->renderCta($section);

                continue;
            }

            if (! empty($section['numbered'])) {
                $numberedIndex++;
            }

            $html[] = '<section id="'.e($section['anchor']).'">';

            if (! empty($section['show_heading']) && ! empty($section['title'])) {
                if (! empty($section['label'])) {
                    $html[] = '<p class="blog-question-label">'.e($section['label']).'</p>';
                } elseif (! empty($section['numbered'])) {
                    $html[] = '<p class="blog-question-label">Question '.sprintf('%02d', $numberedIndex)
                        .' of '.sprintf('%02d', $numberedTotal).'</p>';
                }
                $html[] = '<h2>'.e($section['title']).'</h2>';
            }

            foreach ($section['blocks'] as $block) {
                $html[] = $this->renderBlock($block);
            }

            $html[] = '</section>';
        }

        return implode("\n", $html);
    }

    private function renderCta(array $section): string
    {
        $title = $section['title'] !== '' ? '<h2>'.e($section['title']).'</h2>' : '';
        $button = $section['button'] !== '' && $section['href'] !== ''
            ? '<a class="blog-cta-button" href="'.e($section['href']).'">'.e($section['button']).'</a>'
            : '';
        $id = ! empty($section['anchor']) ? ' id="'.e($section['anchor']).'"' : '';

        return '<aside class="blog-right-cta"'.$id.'>'
            .$title.$this->renderParagraphs($section['text']).$button.'</aside>';
    }

    private function renderBlock(array $block): string
    {
        return match ($block['type']) {
            'text' => $this->renderParagraphs($block['body']),
            'image' => $this->renderImage($block),
            'highlight' => $this->renderHighlight($block),
            'list' => $this->renderList($block),
            'table' => $this->renderTable($block),
            'faq' => $this->renderFaq($block),
            'terms' => $this->renderTerms($block),
            'cta' => $this->renderCta($block),
        };
    }

    private function renderParagraphs(string $text): string
    {
        return implode("\n", array_map(
            fn ($paragraph) => '<p>'.Markup::inline($paragraph).'</p>',
            Markup::paragraphs($text)
        ));
    }

    private function renderImage(array $block): string
    {
        $caption = $block['caption'] !== '' ? '<figcaption>'.e($block['caption']).'</figcaption>' : '';

        return '<figure class="blog-image"><img src="'.e($block['src']).'" alt="'.e($block['alt']).'" loading="lazy">'
            .$caption.'</figure>';
    }

    private function renderHighlight(array $block): string
    {
        if ($block['variant'] === 'box') {
            $label = $block['label'] !== '' ? '<strong>'.e($block['label']).'</strong>' : '';
            $excerptAttribute = ! empty($block['is_excerpt']) ? ' data-blog-excerpt="true"' : '';

            return '<aside class="blog-highlight-box"'.$excerptAttribute.'>'.$label.$this->renderParagraphs($block['body']).'</aside>';
        }

        return '<blockquote class="blog-highlight">'.$this->renderParagraphs($block['body']).'</blockquote>';
    }

    private function renderList(array $block): string
    {
        $tag = $block['style'] === 'bullets' ? 'ul' : 'ol';
        $items = [];

        foreach ($block['items'] as $item) {
            if ($block['style'] === 'steps' && $item['title'] !== '') {
                $items[] = '<li><strong>'.Markup::inline($item['title']).'</strong>'
                    .($item['body'] !== '' ? '<p>'.Markup::inline($item['body']).'</p>' : '').'</li>';
            } else {
                $items[] = '<li>'.Markup::inline($item['body']).'</li>';
            }
        }

        $title = $block['style'] === 'takeaways'
            ? '<p class="blog-takeaways-title">'.e($block['title'] ?: 'Key takeaways').'</p>'
            : '';

        return $title.'<'.$tag.' class="blog-list blog-list-'.$block['style'].'">'.implode('', $items).'</'.$tag.'>';
    }

    private function renderTable(array $block): string
    {
        $header = implode('', array_map(fn ($column) => '<th scope="col">'.e($column).'</th>', $block['columns']));
        $rows = [];

        foreach ($block['rows'] as $row) {
            $cells = [];
            foreach ($row as $index => $cell) {
                $cells[] = $index === 0
                    ? '<th scope="row">'.Markup::inline($cell).'</th>'
                    : '<td>'.Markup::inline($cell).'</td>';
            }
            $rows[] = '<tr>'.implode('', $cells).'</tr>';
        }

        $caption = $block['caption'] !== '' ? '<caption>'.e($block['caption']).'</caption>' : '';
        $note = $block['note'] !== '' ? '<p class="blog-table-note">'.Markup::inline($block['note']).'</p>' : '';

        return '<figure class="blog-table">'.$caption.'<table><thead><tr>'.$header.'</tr></thead><tbody>'
            .implode('', $rows).'</tbody></table>'.$note.'</figure>';
    }

    private function renderFaq(array $block): string
    {
        $items = [];
        foreach ($block['items'] as $index => $item) {
            $items[] = '<details'.($index === 0 ? ' open' : '').'><summary>'.e($item['q'])
                .'</summary>'.$this->renderParagraphs($item['a']).'</details>';
        }

        return '<div class="blog-faq">'.implode('', $items).'</div>';
    }

    private function renderTerms(array $block): string
    {
        $items = [];
        foreach ($block['items'] as $item) {
            $items[] = '<dt>'.e($item['term']).'</dt><dd>'.Markup::inline($item['definition']).'</dd>';
        }

        return '<div class="blog-terms"><h3>'.e($block['title']).'</h3><dl>'.implode('', $items).'</dl></div>';
    }
}
