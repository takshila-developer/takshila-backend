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
            $def = $this->pipeline->stage($stageKey);
            if (! $def) {
                continue;
            }

            /** @var OrderStage|null $stageRecord */
            $stageRecord = $orderItem->stages->firstWhere('stage', $stageKey);
            $previousKey = $this->pipeline->previousStageKey($stageKey);

            $isCompleted = $this->isStageCompleted($orderItem, $stageKey, $stageRecord);
            $isCurrent = $this->isStageCurrent($orderItem, $stageKey, $currentStageName, $isCompleted, $stageRecord);
            $canAccess = $this->canAccessStage($orderItem, $stageKey, $previousKey, $isCompleted);

            $steps[$stageKey] = [
                'key' => $stageKey,
                'label' => $stageRecord?->label ?? $def['label'],
                'order' => $stageRecord?->sort_order ?? $def['order'],
                'view' => $def['view'],
                'status' => $stageRecord?->status ?? 'pending',
                'is_completed' => $isCompleted,
                'is_current' => $isCurrent,
                'can_access' => $canAccess,
                'stage_data' => $stageRecord,
            ];
        }

        return $steps;
    }

    private function isStageCompleted(
        OrderItem $orderItem,
        string $stageKey,
        ?OrderStage $stageRecord,
    ): bool {
        if ($stageRecord?->status === 'completed' || $stageRecord?->completed_at !== null) {
            return true;
        }

        if ($stageKey === 'cad_approved') {
            return $orderItem->submissions
                ->where('type', 'cad')
                ->where('status', 'approved')
                ->isNotEmpty();
        }

        $submissionTypes = $this->pipeline->stage($stageKey)['submission_types'] ?? [];
        if ($submissionTypes !== [] && $stageKey !== 'cad_approved') {
            foreach ($submissionTypes as $type) {
                if ($orderItem->submissions->where('type', $type)->isNotEmpty()) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isStageCurrent(
        OrderItem $orderItem,
        string $stageKey,
        ?string $currentStageName,
        bool $isCompleted,
        ?OrderStage $stageRecord,
    ): bool {
        if ($isCompleted) {
            return false;
        }

        if ($stageKey === 'cad_approved') {
            $hasPendingCad = $orderItem->submissions
                ->where('type', 'cad')
                ->whereIn('status', ['under_review', 'pending'])
                ->isNotEmpty();

            return $hasPendingCad
                || ($stageRecord && ($stageRecord->is_active || $stageRecord->status === 'in_progress'))
                || $currentStageName === $stageKey;
        }

        return $currentStageName === $stageKey
            || ($stageRecord?->is_active ?? false)
            || ($stageRecord?->status === 'in_progress');
    }

    private function canAccessStage(
        OrderItem $orderItem,
        string $stageKey,
        ?string $previousKey,
        bool $isCompleted,
    ): bool {
        if ($stageKey === 'order_placed') {
            return true;
        }

        if ($isCompleted) {
            return true;
        }

        if ($previousKey === null) {
            return true;
        }

        $previousRecord = $orderItem->stages->firstWhere('stage', $previousKey);
        if (! $this->isStageCompleted($orderItem, $previousKey, $previousRecord)) {
            return false;
        }

        if ($stageKey === 'diamond_sourced' && $this->pipeline->hasStage('cad_approved')) {
            return $orderItem->submissions
                ->where('type', 'cad')
                ->where('status', 'approved')
                ->isNotEmpty();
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
