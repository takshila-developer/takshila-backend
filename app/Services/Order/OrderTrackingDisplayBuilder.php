<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\OrderStage;

class OrderTrackingDisplayBuilder
{
    public const SECTION_IN_PRODUCTION = 'in_production';

    /**
     * Customer-facing progress rows (7-step universal flow; production substeps nested).
     *
     * @return list<array<string, mixed>>
     */
    public function buildCustomerProgress(OrderItem $orderItem, OrderTrackingPipeline $pipeline): array
    {
        $orderItem->loadMissing(['stages', 'submissions']);
        $steps = (new OrderTrackingStepBuilder($pipeline))->buildForItem($orderItem);

        $systemKeys = $pipeline->plannedSystemStageKeys();
        $productionRecords = $this->productionStageRecords($orderItem);
        $rows = [];

        foreach ($systemKeys as $systemKey) {
            if ($systemKey === OrderStage::KEY_FINAL_PRODUCT) {
                $rows[] = $this->buildInProductionSection($productionRecords, $steps, $orderItem, $pipeline);
            }

            $record = $orderItem->stages->first(
                fn (OrderStage $s) => ! $s->isCustomProduction() && $s->systemKey() === $systemKey
            );

            if (! $record) {
                continue;
            }

            $step = $steps[$record->stage] ?? null;
            if (! $step) {
                continue;
            }

            $meta = OrderStageMetadata::forRecord($record, $pipeline);
            $rows[] = $this->progressRow($record, $step, $meta, $pipeline, $orderItem);
        }

        return $rows;
    }

    /**
     * Artisan/admin manage UI sections.
     *
     * @return list<array<string, mixed>>
     */
    public function buildManageSections(
        OrderItem $orderItem,
        OrderTrackingPipeline $pipeline,
        array $availableSteps,
        bool $canAddProductionStage,
    ): array {
        $orderItem->loadMissing(['stages', 'submissions']);
        $systemKeys = $pipeline->plannedSystemStageKeys();
        $productionRecords = $this->productionStageRecords($orderItem);
        $sections = [];
        $productionGateOpen = app(OrderItemTrackingService::class)->isProductionGateOpen($orderItem);
        $tracking = app(OrderItemTrackingService::class);
        $hubComplete = $tracking->isProductionHubComplete($orderItem);
        $allProductionDone = $this->allProductionStepsComplete($orderItem, $availableSteps);
        // Empty milestones count as "done" for eligibility; hub still needs explicit complete.
        $milestonesReady = $productionRecords->isEmpty() || $allProductionDone;
        $canCompleteHub = $productionGateOpen && ! $hubComplete && $milestonesReady;

        foreach ($systemKeys as $systemKey) {
            if ($systemKey === OrderStage::KEY_FINAL_PRODUCT) {
                $sections[] = [
                    'type' => 'production_hub',
                    'key' => self::SECTION_IN_PRODUCTION,
                    'label' => 'In Production',
                    'optional' => true,
                    'optional_skipped' => $hubComplete && $productionRecords->isEmpty(),
                    'is_completed' => $hubComplete,
                    'can_access' => $productionGateOpen,
                    'can_complete' => $canCompleteHub,
                    'can_add' => $canAddProductionStage && $productionGateOpen && ! $hubComplete,
                    'completed_at' => $orderItem->production_hub_completed_at?->toIso8601String(),
                    'steps' => $this->productionStepCards($productionRecords, $availableSteps, $pipeline, $orderItem),
                ];
            }

            $record = $orderItem->stages->first(
                fn (OrderStage $s) => ! $s->isCustomProduction() && $s->systemKey() === $systemKey
            );

            if (! $record || ! isset($availableSteps[$record->stage])) {
                continue;
            }

            $sections[] = [
                'type' => 'system',
                'key' => $record->stage,
                'step' => $availableSteps[$record->stage],
            ];
        }

        return $sections;
    }

    /**
     * Flat step keys for legacy callers (system + custom production only).
     *
     * @return list<string>
     */
    public function orderedStageKeys(OrderItem $orderItem, OrderTrackingPipeline $pipeline): array
    {
        $orderItem->loadMissing('stages');
        $keys = [];

        foreach ($pipeline->plannedSystemStageKeys() as $systemKey) {
            if ($systemKey === OrderStage::KEY_FINAL_PRODUCT) {
                foreach ($this->productionStageRecords($orderItem) as $record) {
                    $keys[] = $record->stage;
                }
            }

            $record = $orderItem->stages->first(
                fn (OrderStage $s) => ! $s->isCustomProduction() && $s->systemKey() === $systemKey
            );
            if ($record) {
                $keys[] = $record->stage;
            }
        }

        return $keys;
    }

    /**
     * @return \Illuminate\Support\Collection<int, OrderStage>
     */
    private function productionStageRecords(OrderItem $orderItem)
    {
        return $orderItem->stages
            ->filter(fn (OrderStage $s) => $s->isCustomProduction())
            ->sortBy(fn (OrderStage $s) => [$s->sort_order ?? 999, $s->id])
            ->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, OrderStage>  $productionRecords
     * @param  array<string, array<string, mixed>>  $steps
     * @return array<string, mixed>
     */
    private function buildInProductionSection($productionRecords, array $steps, OrderItem $orderItem, OrderTrackingPipeline $pipeline): array
    {
        $subStages = [];
        $productionGateOpen = app(OrderItemTrackingService::class)->isProductionGateOpen($orderItem);
        $hubComplete = app(OrderItemTrackingService::class)->isProductionHubComplete($orderItem);

        foreach ($productionRecords as $record) {
            $step = $steps[$record->stage] ?? null;
            if (! $step) {
                continue;
            }

            $meta = OrderStageMetadata::forRecord($record, $pipeline);
            $subStages[] = $this->progressRow($record, $step, $meta, $pipeline, $orderItem);
        }

        return [
            'stage' => self::SECTION_IN_PRODUCTION,
            'view' => self::SECTION_IN_PRODUCTION,
            'label' => 'In Production',
            'section' => true,
            'optional' => true,
            'optional_skipped' => $hubComplete && $productionRecords->isEmpty(),
            'can_access' => $productionGateOpen,
            'tracking_pipeline' => $pipeline->key,
            'sub_stages' => $subStages,
            'is_completed' => $hubComplete,
            'is_current' => $productionGateOpen && ! $hubComplete,
            'started_at' => collect($subStages)->pluck('started_at')->filter()->sort()->first(),
            'completed_at' => $hubComplete
                ? ($orderItem->production_hub_completed_at?->toIso8601String()
                    ?? collect($subStages)->pluck('completed_at')->filter()->sort()->last())
                : null,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, OrderStage>  $productionRecords
     * @param  array<string, array<string, mixed>>  $availableSteps
     * @return list<array<string, mixed>>
     */
    private function productionStepCards($productionRecords, array $availableSteps, OrderTrackingPipeline $pipeline, OrderItem $orderItem): array
    {
        $cards = [];
        foreach ($productionRecords as $record) {
            if (! isset($availableSteps[$record->stage])) {
                continue;
            }
            $cards[] = [
                'key' => $record->stage,
                'step' => $availableSteps[$record->stage],
            ];
        }

        return $cards;
    }

    private function formatProgressTimestamp(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }

    /**
     * @param  array<string, array<string, mixed>>  $availableSteps
     */
    private function allProductionStepsComplete(OrderItem $orderItem, array $availableSteps): bool
    {
        foreach ($this->productionStageRecords($orderItem) as $record) {
            $step = $availableSteps[$record->stage] ?? null;
            if (! $step || ! ($step['is_completed'] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function progressRow(OrderStage $record, array $step, array $meta, OrderTrackingPipeline $pipeline, OrderItem $orderItem): array
    {
        $startedAt = $record->started_at;
        $submissionTypes = $meta['submission_types'] ?? [];

        if (! $startedAt && $submissionTypes !== []) {
            $firstSubmission = $orderItem->submissions
                ->whereIn('type', array_merge($submissionTypes, [$record->submissionType()]))
                ->sortByDesc('submitted_at')
                ->first();
            $startedAt = $firstSubmission?->submitted_at;
        }

        $canAccess = (bool) ($step['can_access'] ?? true);

        return [
            'stage' => $record->stage,
            'view' => $meta['view'] ?? $record->stage,
            'label' => $record->label ?? $meta['label'],
            'status' => $record->status ?? 'pending',
            'stage_type' => $meta['stage_type'] ?? OrderStage::TYPE_SYSTEM,
            'tracking_pipeline' => $pipeline->key,
            'is_completed' => (bool) $step['is_completed'],
            'is_current' => (bool) $step['is_current'],
            'can_access' => $canAccess,
            'started_at' => $canAccess ? $this->formatProgressTimestamp($startedAt) : null,
            'completed_at' => $canAccess ? $this->formatProgressTimestamp($record->completed_at) : null,
        ];
    }
}
