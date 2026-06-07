<?php

namespace App\Services\Order;

use App\Models\OrderItem;
use App\Models\OrderStage;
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
        private readonly bool $includeProductVerified = true,
        private readonly bool $includeProductApproval = true,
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

    public static function forOrderItem(OrderItem $orderItem): self
    {
        $orderItem->loadMissing(['stages']);

        $key = $orderItem->tracking_pipeline
            ?: OrderTrackingPipelineResolver::resolveKeyForOrderItem($orderItem);

        $stageKeys = self::filterStageKeysFromOrder($orderItem);

        if ($stageKeys !== []) {
            $normalized = array_map(
                fn (string $k) => OrderStage::normalizeSystemKey($k) ?? $k,
                $stageKeys
            );

            return new self(
                $key,
                in_array(OrderStage::KEY_PRODUCT_VERIFIED, $normalized, true)
                    || in_array('certification', $stageKeys, true),
                in_array(OrderStage::KEY_PRODUCT_APPROVAL, $normalized, true)
                    || in_array('cad_approved', $stageKeys, true)
                    || in_array('product_approval', $stageKeys, true)
                    || in_array('product_approved', $stageKeys, true),
                $stageKeys,
            );
        }

        $orderItem->loadMissing('product');

        return self::forProduct($orderItem->product);
    }

    public static function forProduct(?Product $product): self
    {
        $key = OrderTrackingPipelineResolver::resolveKeyForProduct($product);

        return new self(
            $key,
            (bool) $product?->certificationIsRequired(),
            OrderTrackingPipelineResolver::productRequiresApproval($product),
        );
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

        return $this->plannedSystemStageKeys();
    }

    /**
     * System stages only — used when seeding a new order item.
     *
     * @return list<string>
     */
    public function plannedSystemStageKeys(): array
    {
        $keys = [OrderStage::KEY_ORDER_CONFIRMED];

        if ($this->includeProductApproval) {
            $keys[] = OrderStage::KEY_PRODUCT_APPROVAL;
        }

        $keys[] = OrderStage::KEY_FINAL_PRODUCT;

        if ($this->includeProductVerified) {
            $keys[] = OrderStage::KEY_PRODUCT_VERIFIED;
        }

        $keys[] = OrderStage::KEY_SHIPPING;
        $keys[] = OrderStage::KEY_DELIVERED;

        return $keys;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function systemStage(string $systemKey): ?array
    {
        $systemKey = OrderStage::normalizeSystemKey($systemKey) ?? $systemKey;
        $stage = $this->definition['stages'][$systemKey] ?? null;

        return $stage ? array_merge($stage, ['key' => $systemKey]) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stage(string $stageKey): ?array
    {
        if (! $this->hasStage($stageKey)) {
            return null;
        }

        if (str_starts_with($stageKey, 'production_')) {
            return [
                'key' => $stageKey,
                'label' => 'Production Step',
                'view' => 'custom_production',
                'submission_types' => [],
            ];
        }

        return $this->systemStage($stageKey);
    }

    public function hasStage(string $stageKey): bool
    {
        if ($this->stageKeysFromOrder !== null) {
            return in_array($stageKey, $this->stageKeysFromOrder, true);
        }

        $normalized = OrderStage::normalizeSystemKey($stageKey) ?? $stageKey;

        if ($normalized === OrderStage::KEY_PRODUCT_APPROVAL && ! $this->includeProductApproval) {
            return false;
        }

        if ($normalized === OrderStage::KEY_PRODUCT_VERIFIED && ! $this->includeProductVerified) {
            return false;
        }

        return isset($this->definition['stages'][$normalized]);
    }

    public function includesProductVerifiedStage(): bool
    {
        if ($this->stageKeysFromOrder !== null) {
            foreach ($this->stageKeysFromOrder as $key) {
                if (in_array(OrderStage::normalizeSystemKey($key) ?? $key, [OrderStage::KEY_PRODUCT_VERIFIED, 'certification'], true)) {
                    return true;
                }
            }

            return false;
        }

        return $this->includeProductVerified;
    }

    public function includesProductApprovalStage(): bool
    {
        if ($this->stageKeysFromOrder !== null) {
            foreach ($this->stageKeysFromOrder as $key) {
                if (in_array(OrderStage::normalizeSystemKey($key) ?? $key, [OrderStage::KEY_PRODUCT_APPROVAL, 'cad_approved', 'product_approval', 'product_approved'], true)) {
                    return true;
                }
            }

            return false;
        }

        return $this->includeProductApproval;
    }

    public function includesCertificationStage(): bool
    {
        return $this->includesProductVerifiedStage();
    }

    /**
     * @return list<string>
     */
    public function submissionTypesForOrderItem(OrderItem $orderItem): array
    {
        $orderItem->loadMissing('stages');
        $types = [];

        foreach ($orderItem->stages as $record) {
            $meta = OrderStageMetadata::forRecord($record, $this);
            foreach ($meta['submission_types'] ?? [] as $type) {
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
        $normalized = OrderStage::normalizeSystemKey($stageKey) ?? $stageKey;

        return (bool) ($this->systemStage($normalized)['requires_customer_approval'] ?? false);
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
                    'order' => $stage['order'] ?? 0,
                    'view' => $stage['view'],
                ];
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private static function filterStageKeysFromOrder(OrderItem $orderItem): array
    {
        return $orderItem->stages
            ->sortBy(fn ($s) => [$s->sort_order ?? 999, $s->id])
            ->filter(function (OrderStage $stage) {
                if ($stage->isCustomProduction()) {
                    return true;
                }

                if (OrderStage::isDeprecatedSystemStage($stage->stage)) {
                    return false;
                }

                $systemKey = $stage->systemKey();

                return in_array($systemKey, [
                    OrderStage::KEY_ORDER_CONFIRMED,
                    OrderStage::KEY_PRODUCT_APPROVAL,
                    OrderStage::KEY_FINAL_PRODUCT,
                    OrderStage::KEY_PRODUCT_VERIFIED,
                    OrderStage::KEY_SHIPPING,
                    OrderStage::KEY_DELIVERED,
                ], true);
            })
            ->pluck('stage')
            ->values()
            ->all();
    }
}
