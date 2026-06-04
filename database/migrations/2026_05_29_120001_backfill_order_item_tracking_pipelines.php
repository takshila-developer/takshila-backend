<?php

use App\Models\OrderItem;
use App\Services\Order\OrderTrackingPipelineResolver;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        OrderItem::query()
            ->whereNull('tracking_pipeline')
            ->with('product.category.parent')
            ->orderBy('id')
            ->chunkById(100, function ($items) {
                foreach ($items as $item) {
                    $item->update([
                        'tracking_pipeline' => OrderTrackingPipelineResolver::resolveKeyForOrderItem($item),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // No rollback — pipeline keys remain valid.
    }
};
