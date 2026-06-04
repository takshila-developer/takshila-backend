<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStage;

class OrderItemTrackingService
{
    /**
     * Resolve pipeline from product once, persist on item, seed all order_stages rows.
     */
    public function initialize(OrderItem $orderItem): void
    {
        $orderItem->loadMissing(['product.category.parent', 'stages']);

        $pipelineKey = OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);
        $pipeline = OrderTrackingPipeline::forProduct($orderItem->product);

        if ($orderItem->tracking_pipeline !== $pipelineKey) {
            $orderItem->update(['tracking_pipeline' => $pipelineKey]);
        }

        $this->seedStages($orderItem, $pipeline);
    }

    public function initializeOrder(Order $order): void
    {
        $order->loadMissing('items.product.category.parent');

        foreach ($order->items as $item) {
            $this->initialize($item);
        }
    }

    /**
     * Mark a stage completed and activate the next planned stage (by sort_order).
     */
    public function completeStage(OrderStage $stage): void
    {
        $now = now();

        $stage->update([
            'status' => 'completed',
            'is_active' => false,
            'completed_at' => $stage->completed_at ?? $now,
        ]);

        $orderItem = $stage->item()->with(['stages' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])->first();
        if (! $orderItem) {
            return;
        }

        $this->activateNextPendingStage($orderItem, $stage->stage);
    }

    /**
     * Transition item to a stage that was seeded at order time (updates row, does not insert).
     */
    public function transitionToStage(OrderItem $orderItem, string $stageKey, bool $markDeliveredComplete = false): OrderStage
    {
        $orderItem->loadMissing(['stages' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        $now = now();

        $orderItem->stages()
            ->where('is_active', true)
            ->update([
                'completed_at' => $now,
                'is_active' => false,
                'status' => 'completed',
            ]);

        /** @var OrderStage $target */
        $target = $orderItem->stages()->where('stage', $stageKey)->firstOrFail();

        $target->update([
            'status' => $markDeliveredComplete ? 'completed' : 'in_progress',
            'started_at' => $target->started_at ?? $now,
            'completed_at' => $markDeliveredComplete ? ($target->completed_at ?? $now) : null,
            'is_active' => ! $markDeliveredComplete,
        ]);

        return $target->fresh();
    }

    /**
     * Begin work on a seeded stage (e.g. first submission).
     */
    public function markStageInProgress(OrderStage $stage): void
    {
        if ($stage->status === 'completed') {
            return;
        }

        $stage->update([
            'status' => 'in_progress',
            'started_at' => $stage->started_at ?? now(),
            'is_active' => true,
        ]);
    }

    private function seedStages(OrderItem $orderItem, OrderTrackingPipeline $pipeline): void
    {
        $existingByStage = $orderItem->stages->keyBy('stage');
        $now = now();

        foreach ($pipeline->stageKeys() as $index => $stageKey) {
            $def = $pipeline->stage($stageKey);
            $sortOrder = (int) ($def['order'] ?? ($index + 1));
            $label = (string) ($def['label'] ?? ucfirst(str_replace('_', ' ', $stageKey)));

            if ($existingByStage->has($stageKey)) {
                $record = $existingByStage->get($stageKey);
                $updates = [];
                if ($record->sort_order === null) {
                    $updates['sort_order'] = $sortOrder;
                }
                if ($record->label === null || $record->label === '') {
                    $updates['label'] = $label;
                }
                if ($updates !== []) {
                    $record->update($updates);
                }

                continue;
            }

            $isOrderPlaced = $stageKey === 'order_placed';

            $orderItem->stages()->create([
                'stage' => $stageKey,
                'sort_order' => $sortOrder,
                'label' => $label,
                'status' => $isOrderPlaced ? 'in_progress' : 'pending',
                'started_at' => $isOrderPlaced ? $now : null,
                'completed_at' => null,
                'is_active' => $isOrderPlaced,
            ]);
        }
    }

    private function activateNextPendingStage(OrderItem $orderItem, string $completedStageKey): void
    {
        $stages = $orderItem->stages->sortBy('sort_order')->values();
        $found = false;

        foreach ($stages as $stage) {
            if ($found && $stage->status === 'pending') {
                $this->markStageInProgress($stage);

                return;
            }

            if ($stage->stage === $completedStageKey) {
                $found = true;
            }
        }
    }
}
