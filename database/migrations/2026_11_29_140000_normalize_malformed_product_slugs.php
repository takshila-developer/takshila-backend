<?php

use App\Models\CmsSection;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// TAK-212: imported products got slugs with accents and apostrophes turned into hyphens or kept raw
// ("pav-signet", "men-s-ring", "lumière"). Rebuilds those from the name with the same rule as every new
// product (Product::generateUniqueSlug), then points saved homepage CMS product links at the current
// /product/{id}-{slug}. Old URLs keep working: the product page 308-redirects any other slug to the current one.
return new class extends Migration
{
    private const PRODUCT_HREF = '#^/product/(\d+)(?:-[^?\#]*)?([?\#].*)?$#u';

    public function up(): void
    {
        DB::table('products')->whereNull('deleted_at')->select('id', 'name', 'slug')->chunkById(200, function ($products): void {
            foreach ($products as $product) {
                $base = Str::slug((string) $product->name) ?: 'product';
                $slug = (string) $product->slug;
                if ($slug === $base || preg_match('/^'.preg_quote($base, '/').'-\d+$/', $slug) === 1) {
                    continue;
                }

                DB::table('products')->where('id', $product->id)->update([
                    'slug' => Product::generateUniqueSlug((string) $product->name, (int) $product->id),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->pointCmsLinksAtCurrentSlugs();
    }

    public function down(): void
    {
        // Irreversible: the malformed slugs are not kept, and the product page redirects them anyway.
    }

    private function pointCmsLinksAtCurrentSlugs(): void
    {
        $pages = [];

        DB::table('cms_sections')->orderBy('id')->get(['id', 'page', 'data'])->each(function (object $row) use (&$pages): void {
            $data = json_decode((string) $row->data, true);
            if (! is_array($data)) {
                return;
            }

            $updated = $this->rewriteLinks($data);
            if ($updated === $data) {
                return;
            }

            DB::table('cms_sections')->where('id', $row->id)->update([
                'data' => json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
            $pages[$row->page] = true;
        });

        foreach (array_keys($pages) as $page) {
            CmsSection::forgetPageCache((string) $page);
        }
    }

    private function rewriteLinks(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->rewriteLinks($item), $value);
        }

        if (! is_string($value) || preg_match(self::PRODUCT_HREF, $value, $match) !== 1) {
            return $value;
        }

        $slug = DB::table('products')->where('id', (int) $match[1])->whereNull('deleted_at')->value('slug');

        return $slug ? "/product/{$match[1]}-{$slug}".($match[2] ?? '') : $value;
    }
};
