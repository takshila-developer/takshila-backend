<?php

namespace App\Models;

use App\Support\Markup;
use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    public const PAGE_FAQS_SETTING_KEY = 'blog_page_faqs';

    protected $fillable = [
        'topic_id',
        'title',
        'description',
        'author_name',
        'meta_title',
        'meta_description',
        'canonical_url',
        'slug',
        'content',
        'sections',
        'left_cta_section',
        'sources',
        'citation_text',
        'author_about',
        'author_image',
        'thumbnail',
        'is_published',
        'published_at',
        'read_time',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'sections' => 'array',
        'left_cta_section' => 'array',
        'sources' => 'array',
    ];

    /** Rendered as HTML on the storefront, so it is sanitised on the way in and on the way out. */
    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => SafeHtml::clean($value),
            set: fn (?string $value) => SafeHtml::clean($value),
        );
    }

    protected function excerpt(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                foreach ($this->sections ?? [] as $section) {
                    foreach ($section['blocks'] ?? [] as $block) {
                        if (($block['type'] ?? null) === 'highlight'
                            && ($block['variant'] ?? null) === 'box'
                            && ! empty($block['is_excerpt'])
                            && ! empty($block['body'])) {
                            return trim(strip_tags(Markup::plain((string) $block['body'])));
                        }
                    }
                }

                return null;
            },
        );
    }

    protected function readTime(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($value !== null && trim($value) !== '') {
                    return trim($value);
                }

                $words = str_word_count(strip_tags((string) $this->content));

                return $words > 0 ? max(1, (int) ceil($words / 200)).' min read' : null;
            },
        );
    }

    protected function answerCount(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                $count = 0;

                foreach ($this->sections ?? [] as $section) {
                    foreach ($section['blocks'] ?? [] as $block) {
                        if (($block['type'] ?? null) !== 'faq') {
                            continue;
                        }

                        foreach ($block['items'] ?? [] as $item) {
                            if (is_array($item)
                                && trim((string) ($item['q'] ?? '')) !== ''
                                && trim((string) ($item['a'] ?? '')) !== '') {
                                $count++;
                            }
                        }
                    }
                }

                return $count;
            },
        );
    }

    public static function globalFaqs(): array
    {
        $json = Setting::get(self::PAGE_FAQS_SETTING_KEY);
        if ($json === null || trim($json) === '') {
            return [];
        }

        $faqs = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($faqs)) {
            throw new \UnexpectedValueException('Blog page FAQs setting must contain a JSON array.');
        }

        return array_values(array_filter(
            $faqs,
            fn ($faq) => is_array($faq)
                && trim((string) ($faq['question'] ?? '')) !== ''
                && trim((string) ($faq['answer'] ?? '')) !== '',
        ));
    }

    public static function setGlobalFaqs(array $faqs): void
    {
        Setting::set(
            self::PAGE_FAQS_SETTING_KEY,
            json_encode(array_values($faqs), JSON_THROW_ON_ERROR),
            'json',
            'blog',
        );
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(BlogTopic::class);
    }
}
