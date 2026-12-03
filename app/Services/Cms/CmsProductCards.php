<?php

namespace App\Services\Cms;

use App\Models\Product;
use App\Services\JewelryCalculationService;

/**
 * Homepage product cards are picked in the CMS by product URL and keep the price from that moment.
 * On every read they get the product's current price and canonical link, and cards whose product is
 * no longer on sale (or has no price) are dropped, so Home shows the same price as Shop and the product page.
 */
class CmsProductCards
{
    /** Section key => field holding a list of product cards. `engagement.tab_products[].items` is handled too. */
    private const CARD_LISTS = [
        'engagement' => 'items',
        'product_showcase' => 'items',
        'halloween' => 'products',
    ];

    public function __construct(private readonly JewelryCalculationService $calculator) {}

    /**
     * @param  array<string, mixed>  $sections
     * @return array<string, mixed>
     */
    public function refresh(array $sections): array
    {
        $ids = [];
        $this->mapCardLists($sections, function (array $cards) use (&$ids): array {
            foreach ($cards as $card) {
                $id = $this->productId($card);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }

            return $cards;
        });

        if ($ids === []) {
            return $sections;
        }

        $products = Product::query()
            ->whereIn('id', array_values($ids))
            ->where('is_active', true)
            ->where('is_community_uploaded', true)
            ->get()
            ->keyBy('id');
        $prices = $products->map(fn (Product $product): float => (float) $product->getDisplayPrice($this->calculator));

        return $this->mapCardLists($sections, function (array $cards) use ($products, $prices): array {
            $fresh = [];
            foreach ($cards as $card) {
                $id = $this->productId($card);
                if ($id <= 0) {
                    $fresh[] = $card;

                    continue;
                }

                $price = $prices->get($id, 0.0);
                if ($price <= 0) {
                    continue;
                }

                $product = $products->get($id);
                $fresh[] = array_merge($card, [
                    'price' => '$'.number_format($price, 2),
                    'href' => '/product/'.$product->id.($product->slug ? '-'.$product->slug : ''),
                ]);
            }

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $sections
     * @param  callable(array<int, mixed>): array<int, mixed>  $map
     * @return array<string, mixed>
     */
    private function mapCardLists(array $sections, callable $map): array
    {
        foreach (self::CARD_LISTS as $section => $field) {
            if (is_array($sections[$section][$field] ?? null)) {
                $sections[$section][$field] = $map($sections[$section][$field]);
            }
        }

        $tabs = $sections['engagement']['tab_products'] ?? null;
        if (is_array($tabs)) {
            foreach ($tabs as $index => $tab) {
                if (is_array($tab['items'] ?? null)) {
                    $sections['engagement']['tab_products'][$index]['items'] = $map($tab['items']);
                }
            }
        }

        return $sections;
    }

    private function productId(mixed $card): int
    {
        return is_array($card) && is_numeric($card['product_id'] ?? null) ? (int) $card['product_id'] : 0;
    }
}
