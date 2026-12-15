<?php

namespace Tests\Unit;

use App\Support\BlogSectionRenderer;
use App\Support\BlockRegistry;
use App\Support\Markup;
use Tests\TestCase;

class BlogCmsContentTest extends TestCase
{
    public function test_sections_are_whitelisted_and_receive_unique_anchors(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'title' => 'Guide',
                'blocks' => [
                    ['type' => 'text', 'body' => 'Intro'],
                    ['type' => 'unknown', 'body' => 'Discard this'],
                ],
            ],
            [
                'title' => 'Guide',
                'blocks' => [['type' => 'faq', 'items' => [['q' => 'Q?', 'a' => 'A.']]]],
            ],
        ]);

        self::assertSame(['guide', 'guide-2'], array_column($sections, 'anchor'));
        self::assertSame(['text'], array_column($sections[0]['blocks'], 'type'));
        self::assertSame(['faq'], array_column($sections[1]['blocks'], 'type'));
    }

    public function test_rendered_sections_use_safe_html_and_existing_content_markup(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'title' => 'Research <b>guide</b>',
                'numbered' => true,
                'blocks' => [
                    ['type' => 'text', 'body' => '**Bold** <script>alert(1)</script>'],
                    ['type' => 'list', 'style' => 'bullets', 'items' => [['body' => '[Read more](https://example.com)']]],
                ],
            ],
        ]);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertStringContainsString('<h2>Research guide</h2>', $html);
        self::assertStringContainsString('<strong>Bold</strong>', $html);
        self::assertStringContainsString('<a href="https://example.com">Read more</a>', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function test_answer_box_can_be_marked_as_excerpt(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'blocks' => [[
                    'type' => 'highlight',
                    'variant' => 'box',
                    'label' => 'The short answer',
                    'body' => 'This is the excerpt.',
                    'is_excerpt' => true,
                ]],
            ],
        ]);

        self::assertTrue($sections[0]['blocks'][0]['is_excerpt']);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertStringContainsString('data-blog-excerpt="true"', $html);
        self::assertStringContainsString('This is the excerpt.', $html);
    }

    public function test_cta_sections_keep_their_position_and_render_the_configured_link(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'title' => 'Introduction',
                'blocks' => [
                    ['type' => 'text', 'body' => 'Before CTA'],
                    [
                        'type' => 'cta',
                        'title' => 'Design your piece',
                        'text' => 'Compare metals.',
                        'button' => 'Open studio',
                        'href' => '/design-studio',
                    ],
                    ['type' => 'text', 'body' => 'After CTA'],
                ],
            ],
        ]);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertSame('cta', $sections[0]['blocks'][1]['type']);
        self::assertLessThan(strpos($html, 'blog-right-cta'), strpos($html, 'Before CTA'));
        self::assertLessThan(strpos($html, 'After CTA'), strpos($html, 'blog-right-cta'));
        self::assertStringContainsString('<a class="blog-cta-button" href="/design-studio">Open studio</a>', $html);
    }

    public function test_cta_section_discards_unsafe_hrefs(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'blocks' => [[
                    'type' => 'cta',
                    'title' => 'Design your piece',
                    'button' => 'Open studio',
                    'href' => 'javascript:alert(1)',
                ]],
            ],
        ]);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertStringNotContainsString('<a ', $html);
    }

    public function test_multiple_cta_blocks_are_allowed_across_sections(): void
    {
        $sections = BlockRegistry::normalizeSections([
            ['blocks' => [['type' => 'cta', 'title' => 'First CTA']]],
            ['blocks' => [['type' => 'cta', 'title' => 'Second CTA']]],
        ]);

        $ctaBlocks = collect($sections)
            ->flatMap(fn ($section) => $section['blocks'])
            ->where('type', 'cta');

        self::assertCount(2, $ctaBlocks);
        self::assertSame(['First CTA', 'Second CTA'], $ctaBlocks->pluck('title')->all());
    }

    public function test_legacy_cta_sections_are_converted_to_cta_blocks(): void
    {
        $sections = BlockRegistry::normalizeSections([
            ['title' => 'Introduction', 'blocks' => [['type' => 'text', 'body' => 'Before CTA']]],
            ['type' => 'cta', 'title' => 'Design your piece', 'button' => 'Open studio', 'href' => '/studio'],
            ['type' => 'cta', 'title' => 'Explore more', 'button' => 'Learn more', 'href' => '/learn'],
            ['title' => 'Details', 'blocks' => [['type' => 'text', 'body' => 'After CTA']]],
        ]);

        self::assertSame('cta', $sections[0]['blocks'][1]['type']);
        self::assertSame('Details', $sections[1]['title']);
        self::assertCount(2, collect($sections)->flatMap(fn ($section) => $section['blocks'])->where('type', 'cta'));
    }

    public function test_image_blocks_keep_uploaded_images_and_drop_invalid_sources(): void
    {
        $sections = BlockRegistry::normalizeSections([
            [
                'title' => 'Photos',
                'blocks' => [
                    ['type' => 'image', 'src' => 'https://takshila.b-cdn.net/blogs/content_1.jpg', 'alt' => 'Ring on a hand', 'caption' => 'Our <b>oval</b> solitaire'],
                    ['type' => 'image', 'src' => 'javascript:alert(1)', 'alt' => 'Bad'],
                    ['type' => 'image', 'src' => ''],
                ],
            ],
        ]);

        self::assertCount(1, $sections[0]['blocks']);
        self::assertSame('Our oval solitaire', $sections[0]['blocks'][0]['caption']);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertStringContainsString('<img src="https://takshila.b-cdn.net/blogs/content_1.jpg" alt="Ring on a hand" loading="lazy">', $html);
        self::assertStringContainsString('<figcaption>Our oval solitaire</figcaption>', $html);
    }

    public function test_links_must_be_real_addresses(): void
    {
        foreach (['https://example.com/guide?a=1', 'http://www.gia.edu', '/design-studio', '#faq'] as $valid) {
            self::assertSame(1, preg_match(BlockRegistry::HREF_PATTERN, $valid), $valid);
        }
        foreach (['not a url', 'javascript:alert(1)', 'https://notaurl', 'www.example.com', 'https://exa mple.com', '//evil.com', 'mailto:hi@takshila.co'] as $invalid) {
            self::assertSame(0, preg_match(BlockRegistry::HREF_PATTERN, $invalid), $invalid);
        }
    }

    public function test_each_line_of_a_text_block_is_its_own_paragraph(): void
    {
        $sections = BlockRegistry::normalizeSections([
            ['blocks' => [['type' => 'text', 'body' => "First paragraph.\n\nSecond paragraph.\nThird paragraph."]]],
        ]);

        $html = (new BlogSectionRenderer())->render($sections);

        self::assertSame(3, substr_count($html, '<p>'));
        self::assertStringContainsString('<p>Second paragraph.</p>', $html);
    }

    public function test_inline_links_with_invalid_addresses_stay_as_text(): void
    {
        self::assertSame('See [the guide](not-a-link)', (string) Markup::inline('See [the guide](not-a-link)'));
        self::assertSame('See <a href="/guides">the guide</a>', (string) Markup::inline('See [the guide](/guides)'));
    }

    public function test_plain_text_strips_inline_formatting(): void
    {
        self::assertSame('A bold and italic link.', Markup::plain('A **bold** and *italic* [link](https://example.com).'));
    }
}
