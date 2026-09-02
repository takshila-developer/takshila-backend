<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\OrderStage;

class OrderTrackingStepBuilder
{
    public function __construct(
        private readonly OrderTrackingPipeline $pipeline,
    ) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public function buildForItem(OrderItem $orderItem): array
    {
        $orderItem->loadMissing(['stages', 'submissions']);

        $currentStage = $orderItem->stages->firstWhere('is_active', true);
        $currentStageName = $currentStage?->stage;

        $steps = [];

        foreach ($this->pipeline->stageKeys() as $stageKey) {
            /** @var OrderStage|null $stageRecord */
            $stageRecord = $orderItem->stages->firstWhere('stage', $stageKey);
            if (! $stageRecord) {
                continue;
            }

            $def = OrderStageMetadata::forRecord($stageRecord, $this->pipeline);
            $previousKey = $this->pipeline->previousStageKey($stageKey);

            $isCompleted = $this->isStageCompleted($orderItem, $stageRecord, $def);
            $isCurrent = $this->isStageCurrent($orderItem, $stageKey, $currentStageName, $isCompleted, $stageRecord, $def);
            $canAccess = $this->canAccessStage($orderItem, $stageKey, $previousKey, $isCompleted, $def, $stageRecord);

            $steps[$stageKey] = [
                'key' => $stageKey,
                'label' => $def['label'],
                'order' => $def['order'],
                'view' => $def['view'],
                'status' => $stageRecord->status ?? 'pending',
                'stage_type' => $def['stage_type'] ?? OrderStage::TYPE_SYSTEM,
                'is_completed' => $isCompleted,
                'is_current' => $isCurrent,
                'can_access' => $canAccess,
                'stage_data' => $stageRecord,
            ];
        }

        return $steps;
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function isStageCompleted(OrderItem $orderItem, OrderStage $stageRecord, array $def): bool
    {
        if ($this->isBlockedByProductionHub($orderItem, $stageRecord)) {
            return false;
        }

        if ($stageRecord->status === 'completed' || $stageRecord->completed_at !== null) {
            return true;
        }

        $systemKey = $stageRecord->systemKey();

        if ($systemKey === OrderStage::KEY_PRODUCT_APPROVAL) {
            return $orderItem->submissions
                ->where('type', 'cad')
                ->where('status', 'approved')
                ->isNotEmpty();
        }

        $submissionTypes = $def['submission_types'] ?? [];
        if ($submissionTypes !== [] && $systemKey !== OrderStage::KEY_PRODUCT_APPROVAL) {
            foreach ($submissionTypes as $type) {
                if ($orderItem->submissions->where('type', $type)->isNotEmpty()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function isStageCurrent(
        OrderItem $orderItem,
        string $stageKey,
        ?string $currentStageName,
        bool $isCompleted,
        OrderStage $stageRecord,
        array $def,
    ): bool {
        if ($isCompleted) {
            return false;
        }

        if ($this->isBlockedByProductionHub($orderItem, $stageRecord)) {
            return false;
        }

        $systemKey = $stageRecord->systemKey();

        if ($systemKey === OrderStage::KEY_PRODUCT_APPROVAL) {
            $hasPendingCad = $orderItem->submissions
                ->where('type', 'cad')
                ->whereIn('status', ['under_review', 'pending'])
                ->isNotEmpty();

            return $hasPendingCad
                || $stageRecord->is_active
                || $stageRecord->status === 'in_progress'
                || $currentStageName === $stageKey;
        }

        if ($stageRecord->isCustomProduction()) {
            return $stageRecord->is_active
                || $stageRecord->status === 'in_progress'
                || $currentStageName === $stageKey;
        }

        return $currentStageName === $stageKey
            || $stageRecord->is_active
            || $stageRecord->status === 'in_progress';
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function canAccessStage(
        OrderItem $orderItem,
        string $stageKey,
        ?string $previousKey,
        bool $isCompleted,
        array $def,
        OrderStage $stageRecord,
    ): bool {
        $systemKey = OrderStage::normalizeSystemKey($stageKey) ?? $stageKey;

        if ($systemKey === OrderStage::KEY_ORDER_CONFIRMED) {
            return true;
        }

        if ($this->isBlockedByProductionHub($orderItem, $stageRecord)) {
            return false;
        }

        if ($isCompleted) {
            return true;
        }

        if ($stageRecord->isCustomProduction()) {
            if (! app(OrderItemTrackingService::class)->isProductionGateOpen($orderItem)) {
                return false;
            }

            return $this->isPriorCustomProductionComplete($orderItem, $stageKey);
        }

        if ($systemKey === OrderStage::KEY_FINAL_PRODUCT) {
            return app(OrderItemTrackingService::class)->isProductionGateOpen($orderItem);
        }

        if ($previousKey === null) {
            return true;
        }

        $previousRecord = $orderItem->stages->firstWhere('stage', $previousKey);
        if (! $previousRecord) {
            return false;
        }

        $previousDef = OrderStageMetadata::forRecord($previousRecord, $this->pipeline);

        return $this->isStageCompleted($orderItem, $previousRecord, $previousDef);
    }

    /**
     * Final Product and later system stages stay locked until the artisan explicitly
     * completes the In Production hub (matches artisan manage UI gating).
     */
    private function isBlockedByProductionHub(OrderItem $orderItem, OrderStage $stageRecord): bool
    {
        $systemKey = $stageRecord->systemKey();
        if ($systemKey === null) {
            return false;
        }

        $postHubKeys = [
            OrderStage::KEY_FINAL_PRODUCT,
            OrderStage::KEY_PRODUCT_VERIFIED,
            OrderStage::KEY_SHIPPING,
            OrderStage::KEY_DELIVERED,
        ];

        if (! in_array($systemKey, $postHubKeys, true)) {
            return false;
        }

        return ! app(OrderItemTrackingService::class)->isProductionHubComplete($orderItem);
    }

    private function isPriorCustomProductionComplete(OrderItem $orderItem, string $stageKey): bool
    {
        $productionStages = $orderItem->stages
            ->filter(fn (OrderStage $s) => $s->isCustomProduction())
            ->sortBy(fn (OrderStage $s) => [$s->sort_order ?? 999, $s->id])
            ->values();

        $index = $productionStages->search(fn (OrderStage $s) => $s->stage === $stageKey);

        if ($index === false || $index === 0) {
            return true;
        }

        $previous = $productionStages[$index - 1];
        $def = OrderStageMetadata::forRecord($previous, $this->pipeline);

        return $this->isStageCompleted($orderItem, $previous, $def);
    }

    private function allCustomProductionComplete(OrderItem $orderItem): bool
    {
        $productionStages = $orderItem->stages->filter(fn (OrderStage $s) => $s->isCustomProduction());

        if ($productionStages->isEmpty()) {
            return true;
        }

        foreach ($productionStages as $stage) {
            $def = OrderStageMetadata::forRecord($stage, $this->pipeline);
            if (! $this->isStageCompleted($orderItem, $stage, $def)) {
                return false;
            }
        }

        return true;
    }

    public function canTransitionTo(OrderItem $orderItem, string $newStatus): bool
    {
        if (! $this->pipeline->hasStage($newStatus)) {
            return false;
        }

        $steps = $this->buildForItem($orderItem);

        return ($steps[$newStatus]['can_access'] ?? false) || ($steps[$newStatus]['is_completed'] ?? false);
    }
}
