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

    /**
     * Product Approved + Product Verified steps apply when the product requires certification.
     */
    public static function productRequiresCertificationSteps(?Product $product): bool
    {
        return (bool) $product?->certificationIsRequired();
    }

    /** @deprecated Use productRequiresCertificationSteps() */
    public static function productRequiresApproval(?Product $product): bool
    {
        return self::productRequiresCertificationSteps($product);
    }
}
