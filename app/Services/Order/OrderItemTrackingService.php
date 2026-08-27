<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderItemTrackingService
{
    public function initialize(OrderItem $orderItem): void
    {
        $orderItem->unsetRelation('product');
        // Keep product.user so manage/detail payloads retain the designer after refresh.
        $orderItem->loadMissing(['product.user', 'product.category.parent', 'stages']);

        $pipelineKey = OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);
        $pipeline = OrderTrackingPipeline::forProduct($orderItem->product);

        if ($orderItem->tracking_pipeline !== $pipelineKey) {
            $orderItem->update(['tracking_pipeline' => $pipelineKey]);
        }

        $this->seedSystemStages($orderItem, $pipeline);
        $this->migrateLegacyProductionStages($orderItem);
        $this->autoSkipEmptyLegacyProductionPlaceholders($orderItem);
    }

    /**
     * @return list<string> System stage keys that should exist but are missing.
     */
    public function missingSystemStages(OrderItem $orderItem): array
    {
        $orderItem->unsetRelation('product');
        $orderItem->loadMissing(['product.user', 'product.category.parent', 'stages']);

        $pipeline = OrderTrackingPipeline::forProduct($orderItem->product);
        $planned = $pipeline->plannedSystemStageKeys();
        $existing = $this->existingSystemStageKeys($orderItem);

        return array_values(array_filter(
            $planned,
            fn (string $key) => ! in_array($key, $existing, true),
        ));
    }

    /**
     * Add missing system stages for the product's current certification requirements.
     *
     * @return array{missing: list<string>, added: list<string>}
     */
    public function syncMissingSystemStages(OrderItem $orderItem, bool $dryRun = false): array
    {
        $missing = $this->missingSystemStages($orderItem);

        if ($missing === []) {
            return ['missing' => [], 'added' => []];
        }

        if ($dryRun) {
            return ['missing' => $missing, 'added' => []];
        }

        $this->initialize($orderItem->fresh(['product.category.parent', 'stages']));

        $stillMissing = $this->missingSystemStages($orderItem->fresh(['product.category.parent', 'stages']));
        $added = array_values(array_diff($missing, $stillMissing));

        return ['missing' => $missing, 'added' => $added];
    }

    /**
     * Backfill certification stages on existing order items after a product's is_certification flips to 1.
     *
     * @return list<array{order_item_id: int, order_item_number: string|null, missing: list<string>, added: list<string>}>
     */
    public function syncCertificationStagesForProduct(Product $product, bool $dryRun = false): array
    {
        if (! OrderTrackingPipelineResolver::productRequiresCertificationSteps($product)) {
            return [];
        }

        $results = [];

        $product->orderItems()
            ->with(['product.category.parent', 'stages'])
            ->orderBy('id')
            ->each(function (OrderItem $orderItem) use (&$results, $dryRun) {
                $sync = $this->syncMissingSystemStages($orderItem, $dryRun);

                if ($sync['missing'] === []) {
                    return;
                }

                $results[] = [
                    'order_item_id' => $orderItem->id,
                    'order_item_number' => $orderItem->order_item_number,
                    'missing' => $sync['missing'],
                    'added' => $dryRun ? $sync['missing'] : $sync['added'],
                ];
            });

        return $results;
    }

    /**
     * @return list<string>
     */
    private function existingSystemStageKeys(OrderItem $orderItem): array
    {
        return $orderItem->stages
            ->filter(fn (OrderStage $stage) => ! $stage->isCustomProduction())
            ->filter(fn (OrderStage $stage) => ! OrderStage::isDeprecatedSystemStage($stage->stage))
            ->map(fn (OrderStage $stage) => $stage->systemKey() ?? $stage->stage)
            ->unique()
            ->values()
            ->all();
    }

    public function initializeOrder(Order $order): void
    {
        $order->loadMissing('items.product.category.parent');

        foreach ($order->items as $item) {
            $this->initialize($item);
        }
    }

    public function addCustomProductionStage(OrderItem $orderItem, string $label): OrderStage
    {
        $orderItem->loadMissing(['stages']);

        if ($this->isProductionHubComplete($orderItem)) {
            throw ValidationException::withMessages([
                'label' => ['In Production is already complete. Final Product is unlocked.'],
            ]);
        }

        $label = trim($label);
        if ($label === '') {
            throw ValidationException::withMessages([
                'label' => ['Production stage label is required.'],
            ]);
        }

        $bands = config('order_tracking.sort_bands', []);
        $min = (int) ($bands['custom_production_min'] ?? 300);
        $max = (int) ($bands['custom_production_max'] ?? 399);

        $customOrders = $orderItem->stages
            ->filter(fn (OrderStage $s) => $s->isCustomProduction())
            ->pluck('sort_order')
            ->filter()
            ->all();

        $nextOrder = $customOrders === [] ? $min : min(max($customOrders) + 10, $max);

        if ($nextOrder > $max) {
            throw ValidationException::withMessages([
                'label' => ['Maximum number of production stages reached for this order.'],
            ]);
        }

        return $orderItem->stages()->create([
            'stage' => 'production_'.Str::uuid(),
            'stage_type' => OrderStage::TYPE_CUSTOM_PRODUCTION,
            'sort_order' => $nextOrder,
            'label' => $label,
            'status' => 'pending',
            'started_at' => null,
            'completed_at' => null,
            'is_active' => false,
        ]);
    }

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

    public function transitionToStage(OrderItem $orderItem, string $stageKey, bool $markDeliveredComplete = false): OrderStage
    {
        $orderItem->loadMissing(['stages' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        $now = now();
        $normalized = OrderStage::normalizeSystemKey($stageKey) ?? $stageKey;

        $orderItem->stages()
            ->where('is_active', true)
            ->update([
                'completed_at' => $now,
                'is_active' => false,
                'status' => 'completed',
            ]);

        /** @var OrderStage $target */
        $target = $orderItem->stages()
            ->where(function ($q) use ($stageKey, $normalized) {
                $q->where('stage', $stageKey)->orWhere('stage', $normalized);
            })
            ->firstOrFail();

        $target->update([
            'status' => $markDeliveredComplete ? 'completed' : 'in_progress',
            'started_at' => $target->started_at ?? $now,
            'completed_at' => $markDeliveredComplete ? ($target->completed_at ?? $now) : null,
            'is_active' => ! $markDeliveredComplete,
        ]);

        return $target->fresh();
    }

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

    private function seedSystemStages(OrderItem $orderItem, OrderTrackingPipeline $pipeline): void
    {
        $existingByStage = $orderItem->stages->keyBy('stage');
        $now = now();
        $bands = config('order_tracking.sort_bands', []);

        foreach ($pipeline->plannedSystemStageKeys() as $systemKey) {
            $def = $pipeline->systemStage($systemKey);
            if (! $def) {
                continue;
            }

            $sortOrder = (int) ($bands[$systemKey] ?? $def['order'] ?? 0);
            $label = (string) ($def['label'] ?? ucfirst(str_replace('_', ' ', $systemKey)));

            $record = $existingByStage->get($systemKey)
                ?? $existingByStage->first(fn (OrderStage $s) => $s->systemKey() === $systemKey);

            if ($record) {
                $updates = [];
                if ($record->sort_order === null) {
                    $updates['sort_order'] = $sortOrder;
                }
                if ($record->label === null || $record->label === '') {
                    $updates['label'] = $label;
                }
                if ($record->stage_type === null) {
                    $updates['stage_type'] = OrderStage::TYPE_SYSTEM;
                }
                if ($record->stage !== $systemKey && ! $record->isCustomProduction()) {
                    $updates['stage'] = $systemKey;
                }
                if ($updates !== []) {
                    $record->update($updates);
                }

                continue;
            }

            $isFirst = $systemKey === OrderStage::KEY_ORDER_CONFIRMED;

            $orderItem->stages()->create([
                'stage' => $systemKey,
                'stage_type' => OrderStage::TYPE_SYSTEM,
                'sort_order' => $sortOrder,
                'label' => $label,
                'status' => $isFirst ? 'in_progress' : 'pending',
                'started_at' => $isFirst ? $now : null,
                'completed_at' => null,
                'is_active' => $isFirst,
            ]);
        }
    }

    private function migrateLegacyProductionStages(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('stages');
        $bands = config('order_tracking.sort_bands', []);
        $min = (int) ($bands['custom_production_min'] ?? 300);

        foreach ($orderItem->stages as $stage) {
            if ($stage->isCustomProduction()) {
                continue;
            }

            if (! OrderStage::isDeprecatedSystemStage($stage->stage)) {
                continue;
            }

            $stage->update([
                'stage' => 'production_'.$stage->id,
                'stage_type' => OrderStage::TYPE_CUSTOM_PRODUCTION,
                'label' => $stage->label ?: match ($stage->stage) {
                    'diamond_sourced' => 'Diamond Sourced',
                    'ring_in_production' => 'Ring In Production',
                    'in_production' => 'Production Milestone',
                    default => ucfirst(str_replace('_', ' ', $stage->stage)),
                },
                'sort_order' => $stage->sort_order ?? $min,
            ]);
        }
    }

    /**
     * Legacy migrated "In Production" placeholders with no submissions block the flow — auto-skip them.
     */
    private function autoSkipEmptyLegacyProductionPlaceholders(OrderItem $orderItem): void
    {
        $orderItem->loadMissing(['stages', 'submissions']);

        if (! $this->isProductionGateOpen($orderItem)) {
            return;
        }

        foreach ($orderItem->stages as $stage) {
            if (! $stage->isCustomProduction() || $stage->status === 'completed') {
                continue;
            }

            $hasSubmission = $orderItem->submissions
                ->where('order_stage_id', $stage->id)
                ->isNotEmpty();

            if ($hasSubmission) {
                continue;
            }

            $label = strtolower(trim((string) $stage->label));
            $isLegacyPlaceholder = in_array($label, ['in production', 'production milestone'], true);

            if ($isLegacyPlaceholder) {
                $this->completeStage($stage);
            }
        }
    }

    public function isProductionGateOpen(OrderItem $orderItem): bool
    {
        $orderItem->loadMissing(['stages', 'submissions']);
        $pipeline = OrderTrackingPipeline::forOrderItem($orderItem);

        $confirmed = $orderItem->stages->first(
            fn (OrderStage $s) => $s->systemKey() === OrderStage::KEY_ORDER_CONFIRMED
        );

        if ($confirmed && $confirmed->status !== 'completed' && $confirmed->completed_at === null) {
            return false;
        }

        if ($pipeline->includesProductApprovalStage()) {
            $approval = $orderItem->stages->first(
                fn (OrderStage $s) => $s->systemKey() === OrderStage::KEY_PRODUCT_APPROVAL
            );

            if (! $approval) {
                return false;
            }

            $approved = $orderItem->submissions
                ->where('type', 'cad')
                ->where('status', 'approved')
                ->isNotEmpty();

            if (! $approved && $approval->status !== 'completed' && $approval->completed_at === null) {
                return false;
            }
        }

        return true;
    }

    public function isProductionHubComplete(OrderItem $orderItem): bool
    {
        return $orderItem->production_hub_completed_at !== null;
    }

    /**
     * Explicitly finish the optional In Production hub so Final Product can unlock.
     * Requires production gate open and all custom production milestones (if any) completed.
     */
    public function completeProductionHub(OrderItem $orderItem): void
    {
        $orderItem->loadMissing(['stages', 'submissions']);

        if ($this->isProductionHubComplete($orderItem)) {
            return;
        }

        if (! $this->isProductionGateOpen($orderItem)) {
            throw ValidationException::withMessages([
                'production_hub' => 'Confirm the order (and product approval when required) before completing In Production.',
            ]);
        }

        $incomplete = $orderItem->stages
            ->filter(fn (OrderStage $s) => $s->isCustomProduction())
            ->filter(fn (OrderStage $s) => $s->status !== 'completed' && $s->completed_at === null);

        if ($incomplete->isNotEmpty()) {
            throw ValidationException::withMessages([
                'production_hub' => 'Complete all production milestones before finishing In Production.',
            ]);
        }

        $orderItem->forceFill([
            'production_hub_completed_at' => now(),
        ])->save();
    }

    private function activateNextPendingStage(OrderItem $orderItem, string $completedStageKey): void
    {
        $stages = $orderItem->stages->sortBy(fn ($s) => [$s->sort_order ?? 999, $s->id])->values();
        $completed = $stages->firstWhere('stage', $completedStageKey);

        // Completing a production milestone only opens the next production step.
        // Final Product / later system stages stay pending until the artisan starts them.
        if ($completed?->isCustomProduction()) {
            $found = false;
            foreach ($stages as $stage) {
                if ($found && $stage->isCustomProduction() && $stage->status === 'pending') {
                    $this->markStageInProgress($stage);

                    return;
                }

                if ($stage->stage === $completedStageKey) {
                    $found = true;
                }
            }

            return;
        }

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
