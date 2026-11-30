<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * Storefront card badges backed by real data only, so cards never make unsupported claims.
 */
class ProductBadgeService
{
    public const BADGE_BESTSELLER = 'Bestseller';

    public const BADGE_NEW = 'New';

    private const NEW_FOR_DAYS = 14;

    private const BESTSELLER_LIMIT = 12;

    private const BESTSELLER_MIN_ORDERS = 2;

    private const BESTSELLER_WINDOW_DAYS = 90;

    private const PAID_ORDER_STATUSES = ['paid', 'shipped', 'completed'];

    private const BESTSELLER_CACHE_KEY = 'storefront:bestseller-product-ids';

    private const BESTSELLER_CACHE_MINUTES = 30;

    /** @var list<int>|null */
    private ?array $bestsellerIds = null;

    public function badgeFor(Product $product): ?string
    {
        if (in_array((int) $product->id, $this->bestsellerProductIds(), true)) {
            return self::BADGE_BESTSELLER;
        }

        if ($product->created_at?->greaterThanOrEqualTo(now()->subDays(self::NEW_FOR_DAYS))) {
            return self::BADGE_NEW;
        }

        return null;
    }

    /**
     * The most-ordered products of the last 90 days, by distinct paid orders.
     *
     * @return list<int>
     */
    public function bestsellerProductIds(): array
    {
        return $this->bestsellerIds ??= Cache::remember(
            self::BESTSELLER_CACHE_KEY,
            now()->addMinutes(self::BESTSELLER_CACHE_MINUTES),
            fn (): array => OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNull('orders.deleted_at')
                ->whereIn('orders.payment_status', self::PAID_ORDER_STATUSES)
                ->where('orders.created_at', '>=', now()->subDays(self::BESTSELLER_WINDOW_DAYS))
                ->groupBy('order_items.product_id')
                ->havingRaw('COUNT(DISTINCT orders.id) >= ?', [self::BESTSELLER_MIN_ORDERS])
                ->orderByRaw('COUNT(DISTINCT orders.id) DESC')
                ->orderBy('order_items.product_id')
                ->limit(self::BESTSELLER_LIMIT)
                ->pluck('order_items.product_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        );
    }
}
