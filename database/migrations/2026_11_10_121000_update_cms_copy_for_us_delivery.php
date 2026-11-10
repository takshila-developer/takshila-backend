<?php

use App\Models\CmsSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Confirmed copy changes from the Nov 2026 SEO brief (section 7) applied to saved CMS content:
// "delivered in 15 days" → "7–15 days", US-only shipping (no EU/UK claims), US spelling
// ("jewelry"/"jeweler") and links to URLs that now redirect. Only exact outdated phrases are
// touched, so other admin edits are preserved. Idempotent.
return new class extends Migration
{
    /** @var array<string, string> */
    private const PHRASES = [
        'Fully insured, US & EU' => 'Fully insured, US delivery',
    ];

    // UK → US spelling (jewellery → jewelry, jeweller(s) → jeweler(s)), case preserved. Words inside
    // URLs, file names and slugs ("/fine-jewellery", "jewellery.jpg", "?c=jewellery") are left alone.
    private const UK_SPELLING = '#(?<![\w/.=\-])(jewel)(?:le(ry)|l(ers?))(?![\w/\-])(?!\.\w)#i';

    private const SLUG = '#^[a-z0-9]+(?:[-_][a-z0-9]+)*$#';

    /** @var array<string, string> */
    private const HREFS = [
        '/community' => '/shop',
        '/contact-us' => '/contact',
        '/how-it-works' => '/how-takshila-works',
        '/terms-&-conditions' => '/terms',
        '/home' => '/',
    ];

    public function up(): void
    {
        $pages = [];

        DB::table('cms_sections')->orderBy('id')->get(['id', 'page', 'section_key', 'data'])->each(
            function (object $row) use (&$pages): void {
                $data = json_decode((string) $row->data, true);
                if (! is_array($data)) {
                    return;
                }

                $updated = $this->rewriteSection($this->rewrite($data), (string) $row->section_key);
                if ($updated === $data) {
                    return;
                }

                DB::table('cms_sections')->where('id', $row->id)->update([
                    'data' => json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                ]);
                $pages[$row->page] = true;
            }
        );

        foreach (array_keys($pages) as $page) {
            CmsSection::forgetPageCache((string) $page);
        }
    }

    public function down(): void
    {
        // Copy corrections are not reverted.
    }

    private function rewrite(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->rewriteString($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $result = [];
        foreach ($value as $key => $item) {
            $result[$key] = $key === 'href' && is_string($item)
                ? (self::HREFS[$item] ?? $item)
                : $this->rewrite($item);
        }

        if (($result['href'] ?? null) === '/shop' && ($result['label'] ?? null) === 'Community') {
            $result['label'] = 'Shop';
        }

        return $result;
    }

    private function rewriteString(string $text): string
    {
        $text = preg_replace('/\b(delivered|made|hand-crafted|crafted) in 15 days\b/i', '$1 in 7–15 days', $text) ?? $text;
        // Experience carousel titles are split: ["At your door in ", "15 days."].
        $text = preg_replace('/^15 days\./', '7–15 days.', $text) ?? $text;
        $text = strtr($text, self::PHRASES);

        if (preg_match(self::SLUG, $text) === 1) {
            return $text;
        }

        return preg_replace(self::UK_SPELLING, '$1$2$3', $text) ?? $text;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function rewriteSection(array $data, string $sectionKey): array
    {
        if ($sectionKey === 'trust_strip' && is_array($data['items'] ?? null)) {
            $items = array_values(array_filter(
                $data['items'],
                fn ($item): bool => ! preg_match('/duties included|EU & UK|EU and UK/i', ($item['title'] ?? '').' '.($item['detail'] ?? ''))
            ));
            if (count($items) < count($data['items'])) {
                $items[] = ['title' => 'Named artisans', 'detail' => 'See who designed and made your piece'];
            }
            $data['items'] = $items;
        }

        if ($sectionKey === 'promo_banner' && is_string($data['message'] ?? null) && stripos($data['message'], 'halloween') !== false) {
            $data['message'] = 'Made to order · Delivered in 7–15 days (US)';
        }

        return $data;
    }
};
