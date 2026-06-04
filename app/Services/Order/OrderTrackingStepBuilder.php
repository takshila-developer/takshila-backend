<?php

namespace App\Services\Order;

use App\Models\OrderItem;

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
        $orderItem->loadMissing('stages', 'submissions');

        $currentStage = $orderItem->stages->firstWhere('is_active', true);
        $currentStageName = $currentStage?->stage;
        $completedStages = $orderItem->stages
            ->where('is_active', false)
            ->whereNotNull('completed_at')
            ->pluck('stage')
            ->all();

        $steps = [];

        foreach ($this->pipeline->stageKeys() as $stageKey) {
            $def = $this->pipeline->stage($stageKey);
            if (! $def) {
                continue;
            }

            $stageRecord = $orderItem->stages->firstWhere('stage', $stageKey);
            $previousKey = $this->pipeline->previousStageKey($stageKey);

            $isCompleted = $this->isStageCompleted(
                $orderItem,
                $stageKey,
                $completedStages,
                $stageRecord
            );

            $isCurrent = $this->isStageCurrent(
                $orderItem,
                $stageKey,
                $currentStageName,
                $isCompleted,
                $stageRecord
            );

            $canAccess = $this->canAccessStage(
                $orderItem,
                $stageKey,
                $previousKey,
                $completedStages,
                $isCompleted
            );

            $steps[$stageKey] = [
                'key' => $stageKey,
                'label' => $def['label'],
                'order' => $def['order'],
                'view' => $def['view'],
                'is_completed' => $isCompleted,
                'is_current' => $isCurrent,
                'can_access' => $canAccess,
                'stage_data' => $stageRecord,
            ];
        }

        return $steps;
    }

    /**
     * @param  list<string>  $completedStages
     */
    private function isStageCompleted(
        OrderItem $orderItem,
        string $stageKey,
        array $completedStages,
        $stageRecord
    ): bool {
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

        if (in_array($stageKey, $completedStages, true)) {
            return true;
        }

        return $stageRecord
            && ! $stageRecord->is_active
            && $stageRecord->completed_at !== null;
    }

    private function isStageCurrent(
        OrderItem $orderItem,
        string $stageKey,
        ?string $currentStageName,
        bool $isCompleted,
        $stageRecord
    ): bool {
        if ($isCompleted) {
            return false;
        }

        if ($stageKey === 'cad_approved') {
            $hasPendingCad = $orderItem->submissions
                ->where('type', 'cad')
                ->whereIn('status', ['under_review', 'pending'])
                ->isNotEmpty();

            return $hasPendingCad || ($stageRecord && ($stageRecord->is_active || $currentStageName === $stageKey));
        }

        return $currentStageName === $stageKey;
    }

    /**
     * @param  list<string>  $completedStages
     */
    private function canAccessStage(
        OrderItem $orderItem,
        string $stageKey,
        ?string $previousKey,
        array $completedStages,
        bool $isCompleted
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

        if (! $this->isStageCompleted($orderItem, $previousKey, $completedStages, $orderItem->stages->firstWhere('stage', $previousKey))) {
            return false;
        }

        if ($stageKey === 'diamond_sourced' && $this->pipeline->hasStage('cad_approved')) {
            $cadStage = $orderItem->stages->firstWhere('stage', 'cad_approved');
            if ($cadStage) {
                return $orderItem->submissions
                    ->where('type', 'cad')
                    ->where('status', 'approved')
                    ->isNotEmpty();
            }
        }

        if ($stageKey === 'delivered') {
            return in_array('shipping', $completedStages, true) || $orderItem->stages->firstWhere('stage', 'shipping');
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
