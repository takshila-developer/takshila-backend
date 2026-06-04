<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\Product;

class OrderTrackingPipelineResolver
{
    public static function resolveKeyForOrderItem(OrderItem $orderItem): string
    {
        $orderItem->loadMissing('product.category.parent');

        return self::resolveKeyForProduct($orderItem->product);
    }

    public static function resolveKeyForProduct(?Product $product): string
    {
        if (! $product) {
            return config('order_tracking.default_pipeline', 'jewellery_ring');
        }

        $product->loadMissing('category.parent');

        if ($product->isCustomListing()) {
            return 'catalog';
        }

        if ($product->category?->isJewelleryLeaf()) {
            return $product->category->slug === 'ring' ? 'jewellery_ring' : 'jewellery';
        }

        $rootSlug = strtolower(trim((string) ($product->resolvedRootCategorySlug() ?? '')));
        if ($rootSlug === 'jewellery') {
            return 'jewellery';
        }

        return 'catalog';
    }
}
