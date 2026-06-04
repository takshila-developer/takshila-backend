<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\Product;
use InvalidArgumentException;

class OrderTrackingPipeline
{
    /** @var array<string, mixed> */
    private array $definition;

    public function __construct(public readonly string $key)
    {
        $pipelines = config('order_tracking.pipelines', []);
        if (! isset($pipelines[$key])) {
            throw new InvalidArgumentException("Unknown order tracking pipeline: {$key}");
        }

        $this->definition = $pipelines[$key];
    }

    public static function forOrderItem(OrderItem $orderItem): self
    {
        $key = $orderItem->tracking_pipeline
            ?: OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);

        return new self($key);
    }

    public static function forProduct(?Product $product): self
    {
        return new self(OrderTrackingPipelineResolver::resolveKeyForProduct($product));
    }

    public function label(): string
    {
        return (string) ($this->definition['label'] ?? $this->key);
    }

    /**
     * @return list<string>
     */
    public function stageKeys(): array
    {
        $stages = $this->definition['stages'] ?? [];
        uasort($stages, fn ($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        return array_keys($stages);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stage(string $stageKey): ?array
    {
        $stage = $this->definition['stages'][$stageKey] ?? null;

        return $stage ? array_merge($stage, ['key' => $stageKey]) : null;
    }

    public function hasStage(string $stageKey): bool
    {
        return isset($this->definition['stages'][$stageKey]);
    }

    /**
     * DB / submission stage name (e.g. catalog uses in_production but ring_status submission maps to ring_in_production).
     */
    public function submissionStageFor(string $stageKey): string
    {
        $stage = $this->stage($stageKey);

        return (string) ($stage['submission_stage'] ?? $stageKey);
    }

    /**
     * @return list<string>
     */
    public function submissionTypes(): array
    {
        $types = [];
        foreach ($this->definition['stages'] ?? [] as $stage) {
            foreach ($stage['submission_types'] ?? [] as $type) {
                $types[] = $type;
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * Stage key that must be completed before $stageKey is accessible.
     */
    public function previousStageKey(string $stageKey): ?string
    {
        $keys = $this->stageKeys();
        $index = array_search($stageKey, $keys, true);

        if ($index === false || $index === 0) {
            return null;
        }

        return $keys[$index - 1];
    }

    public function requiresCustomerApproval(string $stageKey): bool
    {
        return (bool) ($this->stage($stageKey)['requires_customer_approval'] ?? false);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function stagesForPresenter(): array
    {
        $out = [];
        foreach ($this->stageKeys() as $key) {
            $stage = $this->stage($key);
            if ($stage) {
                $out[$key] = [
                    'label' => $stage['label'],
                    'order' => $stage['order'],
                    'view' => $stage['view'],
                ];
            }
        }

        return $out;
    }
}
