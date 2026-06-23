<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipelineResolver;
use Illuminate\Console\Command;

class SyncOrderItemTrackingStages extends Command
{
    protected $signature = 'order-items:sync-tracking-stages
                            {--order-item= : Sync a single order item by ID}
                            {--product= : Sync all order items for a product ID}
                            {--order= : Sync all order items for an order ID}
                            {--certification-only : Only items whose product requires certification}
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Backfill missing order tracking stages when product certification requirements changed';

    public function handle(OrderItemTrackingService $trackingService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $query = OrderItem::query()->with(['product', 'stages']);

        if ($orderItemId = $this->option('order-item')) {
            $query->whereKey($orderItemId);
        }

        if ($productId = $this->option('product')) {
            $query->where('product_id', $productId);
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
