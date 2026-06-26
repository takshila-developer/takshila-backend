<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipelineResolver;
use Illuminate\Console\Command;

class SyncOrderItemTrackingStages extends Command
{
    protected $signature = 'order-items:sync-tracking-stages
                            {--order-item= : Sync a single order item by ID}
                            {--product= : Sync all order items for a product ID (use after flipping is_certification to 1)}
                            {--order= : Sync all order items for an order ID}
                            {--certification-only : Only items whose product currently requires certification}
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Backfill certification order stages (product_approved, product_verified) for orders placed before is_certification was enabled';

    protected $aliases = ['order-items:sync-certification-stages'];

    public function handle(OrderItemTrackingService $trackingService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($productId = $this->option('product')) {
            return $this->syncForProduct((int) $productId, $trackingService, $dryRun);
        }

        return $this->syncFromQuery($trackingService, $dryRun);
    }

    private function syncForProduct(int $productId, OrderItemTrackingService $trackingService, bool $dryRun): int
    {
        $product = Product::query()->find($productId);

        if (! $product) {
            $this->error("Product {$productId} not found.");

            return self::FAILURE;
        }

        if (! OrderTrackingPipelineResolver::productRequiresCertificationSteps($product)) {
            $this->warn("Product {$productId} does not require certification (is_certification = 0 and stone is not diamond).");

            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '')."Syncing certification stages for product {$productId} ({$product->name})...");

        $results = $trackingService->syncCertificationStagesForProduct($product, $dryRun);

        if ($results === []) {
            $this->info('All order items for this product already have the full certification pipeline.');

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            $this->line("Order item {$result['order_item_number']} (ID {$result['order_item_id']})");
            $this->line('  '.($dryRun ? 'Would add' : 'Added').': '.implode(', ', $result['added']));
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would update ' : 'Updated ').count($results).' order item(s).');

        if ($dryRun) {
            $this->comment('Run again without --dry-run to apply changes.');
        }

        return self::SUCCESS;
    }

    private function syncFromQuery(OrderItemTrackingService $trackingService, bool $dryRun): int
    {
        $query = OrderItem::query()->with(['product', 'stages']);

        if ($orderItemId = $this->option('order-item')) {
            $query->whereKey($orderItemId);
        }

        if ($orderId = $this->option('order')) {
            $query->where('order_id', $orderId);
        }

        if ($this->option('certification-only')) {
            $query->whereHas('product', function ($productQuery) {
                $productQuery->where('is_certification', true);
            });
        }

        $items = $query->orderBy('id')->get();

        if ($items->isEmpty()) {
            $this->warn('No order items matched the given filters.');

            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '').'Checking '.$items->count().' order item(s)...');

        $synced = 0;
        $skipped = 0;

        foreach ($items as $orderItem) {
            $orderItem->unsetRelation('product');
            $orderItem->load(['product', 'stages']);

            $product = $orderItem->product;
            if (! $product) {
                $this->warn("Order item {$orderItem->id}: product missing, skipped.");
                $skipped++;

                continue;
            }

            if (! OrderTrackingPipelineResolver::productRequiresCertificationSteps($product)) {
                $skipped++;

                continue;
            }

            $missing = $trackingService->missingSystemStages($orderItem);

            if ($missing === []) {
                $skipped++;

                continue;
            }

            $this->line("Order item {$orderItem->order_item_number} (ID {$orderItem->id})");
            $this->line('  Product: '.($product->name ?: "ID {$product->id}"));
            $this->line('  Missing stages: '.implode(', ', $missing));

            if ($dryRun) {
                $synced++;

                continue;
            }

            $result = $trackingService->syncMissingSystemStages($orderItem);
            $added = $result['added'] !== [] ? implode(', ', $result['added']) : 'none';
            $this->info("  Added stages: {$added}");
            $synced++;
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would update ' : 'Updated ')."{$synced} order item(s). Skipped {$skipped}.");

        if ($dryRun && $synced > 0) {
            $this->comment('Run again without --dry-run to apply changes.');
        }

        return self::SUCCESS;
    }
}
