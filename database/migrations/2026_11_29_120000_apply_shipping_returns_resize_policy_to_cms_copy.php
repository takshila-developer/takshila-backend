<?php

use App\Models\CmsSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// TAK-152: saved CMS copy still promised "delivered in 7–15 days", free express shipping, 30-day returns,
// free resizing for life and natural diamonds. Only those exact phrases are rewritten to the policy wording,
// so other admin edits are kept. Idempotent; the frontend's fixDeliveryCopy() applies the same rules.
return new class extends Migration
{
    private const DELIVERY = 'Ships within 15 days of your CAD approval';

    private const SHIPPING = 'Standard insured shipping included';

    private const RETURNS = 'Returns within 30 days for a wrong or defective piece';

    private const RESIZE = 'One free resize within 1 year';

    /** @var array<string, string> */
    private const PHRASES = [
        '/\bDelivered (?:with)?in (?:7\s*[–-]\s*)?15 days\b/u' => self::DELIVERY,
        '/\bdelivered (?:with)?in (?:7\s*[–-]\s*)?15 days\b/iu' => 'shipped within 15 days of your CAD approval',
        '/^7\s*[–-]\s*15 days\.$/u' => '15 days.',
        '/\bFree express shipping\b/iu' => self::SHIPPING,
        '/\bFully insured, US (?:delivery|& EU)\b/iu' => 'Insured shipping included',
        '/\bFully insured\b/u' => 'Insured',
        '/\bFree 30-day returns\b/iu' => self::RETURNS,
        '/\b(?:Free resizing for life|Plus Free Resizing)\b/iu' => self::RESIZE,
        '/\bNatural or lab-grown, always disclosed\b/iu' => 'Lab-grown diamonds only',
        '/\blab-grown or natural(?: diamonds)?\b/iu' => 'lab-grown diamonds',
        '/\bnatural or lab-grown\b/iu' => 'lab-grown',
    ];

    /** Trust-strip items whose title was the outdated promise: the policy wording needs both fields. */
    private const TRUST_ITEMS = [
        '/^Delivered (?:with)?in (?:7\s*[–-]\s*)?15 days$/iu' => ['title' => 'Hand-crafted to order', 'detail' => self::DELIVERY],
        '/^Free express shipping$/iu' => ['title' => self::SHIPPING, 'detail' => 'Within the US'],
        '/^(?:Free )?30-day returns$/iu' => ['title' => self::RESIZE, 'detail' => self::RETURNS],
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

                $updated = $this->rewrite($row->section_key === 'trust_strip' ? $this->rewriteTrustStrip($data) : $data);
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
        // Policy copy corrections are not reverted.
    }

    private function rewrite(mixed $value): mixed
    {
        if (is_string($value)) {
            foreach (self::PHRASES as $pattern => $replacement) {
                $value = preg_replace($pattern, $replacement, $value) ?? $value;
            }

            return $value;
        }

        if (! is_array($value)) {
            return $value;
        }

        return array_map(fn (mixed $item): mixed => $this->rewrite($item), $value);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function rewriteTrustStrip(array $data): array
    {
        if (! is_array($data['items'] ?? null)) {
            return $data;
        }

        $data['items'] = array_map(function (mixed $item): mixed {
            if (! is_array($item) || ! is_string($item['title'] ?? null)) {
                return $item;
            }

            foreach (self::TRUST_ITEMS as $pattern => $replacement) {
                if (preg_match($pattern, trim($item['title'])) === 1) {
                    return array_merge($item, $replacement);
                }
            }

            return $item;
        }, $data['items']);

        return $data;
    }
};
