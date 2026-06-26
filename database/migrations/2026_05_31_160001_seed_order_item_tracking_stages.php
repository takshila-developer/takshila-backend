<?php

use App\Models\OrderItem;
use App\Services\Order\OrderItemTrackingService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $service = app(OrderItemTrackingService::class);

        OrderItem::query()
            ->with(['product.category.parent', 'stages'])
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($service) {
                foreach ($items as $item) {
                    try {
                        $service->initialize($item);
                    } catch (\Throwable) {
                        // Skip items that cannot be resolved (deleted product, etc.)
                    }
                }
            });
    }

    public function down(): void
    {
        // Data migration — no rollback of seeded rows.
    }
};
