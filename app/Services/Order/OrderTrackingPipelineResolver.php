<?php

namespace App\Services\Order;

use App\Models\OrderStage;
use App\Models\Product;

class OrderTrackingPipelineResolver
{
    public static function resolveKeyForOrderItem($orderItem): string
    {
        return config('order_tracking.default_pipeline', 'standard');
    }

    public static function resolveKeyForProduct(?Product $product): string
    {
        return config('order_tracking.default_pipeline', 'standard');
    }

    public static function productRequiresApproval(?Product $product): bool
    {
        if (! $product) {
            return false;
        }

        $product->loadMissing('category.parent');

        if ($product->isCustomListing()) {
            return false;
        }

        if ($product->category?->isJewelleryLeaf()) {
            return true;
        }

        return strtolower(trim((string) ($product->resolvedRootCategorySlug() ?? ''))) === 'jewellery';
    }
}
