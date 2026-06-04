<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;

class OrderItemTrackingService
{
    public function initialize(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('product.category.parent');

        $pipelineKey = OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);

        if ($orderItem->tracking_pipeline !== $pipelineKey) {
            $orderItem->update(['tracking_pipeline' => $pipelineKey]);
        }

        $hasOrderPlaced = $orderItem->stages()->where('stage', 'order_placed')->exists();
        if (! $hasOrderPlaced) {
            $orderItem->stages()->create([
                'stage' => 'order_placed',
                'status' => 'in_progress',
                'started_at' => now(),
                'is_active' => true,
            ]);
        }
    }

    public function initializeOrder(Order $order): void
    {
        $order->loadMissing('items.product.category.parent');

        foreach ($order->items as $item) {
            $this->initialize($item);
        }
    }
}
