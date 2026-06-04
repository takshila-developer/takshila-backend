<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\Product;
use InvalidArgumentException;

class OrderTrackingPipeline
{
    /** @var array<string, mixed> */
    private array $definition;

    /** @var list<string>|null */
    private ?array $stageKeysFromOrder = null;

    public function __construct(
        public readonly string $key,
        private readonly bool $includeCertificationStage = true,
        ?array $stageKeysFromOrder = null,
    ) {
        $pipelines = config('order_tracking.pipelines', []);
        if (! isset($pipelines[$key])) {
            throw new InvalidArgumentException("Unknown order tracking pipeline: {$key}");
        }

        $this->definition = $pipelines[$key];
        $this->stageKeysFromOrder = $stageKeysFromOrder !== null && $stageKeysFromOrder !== []
            ? array_values($stageKeysFromOrder)
            : null;
    }

    /**
     * Pipeline for an order item: stage list comes from order_stages (frozen at order time).
     */
    public static function forOrderItem(OrderItem $orderItem): self
    {
        $orderItem->loadMissing(['stages']);

        $key = $orderItem->tracking_pipeline
            ?: OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);

        $stageKeys = $orderItem->stages
            ->sortBy(fn ($s) => [$s->sort_order ?? 999, $s->id])
            ->pluck('stage')
            ->values()
            ->all();

        if ($stageKeys !== []) {
            $includeCertification = in_array('certification', $stageKeys, true);

            return new self($key, $includeCertification, $stageKeys);
        }

        $orderItem->loadMissing('product');

        return new self($key, (bool) $orderItem->product?->certificationIsRequired());
    }

    /**
     * Used only when seeding stages at order creation (reads product once).
     */
    public static function forProduct(?Product $product): self
    {
        $key = OrderTrackingPipelineResolver::resolveKeyForProduct($product);

        return new self($key, (bool) $product?->certificationIsRequired());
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
        if ($this->stageKeysFromOrder !== null) {
            return $this->stageKeysFromOrder;
        }

        $stages = $this->definition['stages'] ?? [];
        uasort($stages, fn ($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        $keys = array_keys($stages);

        if (! $this->includeCertificationStage) {
            $keys = array_values(array_filter($keys, fn (string $key) => $key !== 'certification'));
        }

        return $keys;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stage(string $stageKey): ?array
    {
        if (! $this->hasStage($stageKey)) {
            return null;
        }

        $stage = $this->definition['stages'][$stageKey] ?? null;

        return $stage ? array_merge($stage, ['key' => $stageKey]) : null;
    }

    public function hasStage(string $stageKey): bool
    {
        if ($this->stageKeysFromOrder !== null) {
            return in_array($stageKey, $this->stageKeysFromOrder, true);
        }

        if ($stageKey === 'certification' && ! $this->includeCertificationStage) {
            return false;
        }

        return isset($this->definition['stages'][$stageKey]);
    }

    public function includesCertificationStage(): bool
    {
        if ($this->stageKeysFromOrder !== null) {
            return in_array('certification', $this->stageKeysFromOrder, true);
        }

        return $this->includeCertificationStage;
    }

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
        foreach ($this->stageKeys() as $stageKey) {
            $stage = $this->stage($stageKey);
            foreach ($stage['submission_types'] ?? [] as $type) {
                $types[] = $type;
            }
        }

        return array_values(array_unique($types));
    }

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
