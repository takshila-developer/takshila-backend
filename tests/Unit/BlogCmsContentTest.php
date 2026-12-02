<?php

namespace Tests\Unit;

use App\Support\BlogSectionRenderer;
use App\Support\BlockRegistry;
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
}
