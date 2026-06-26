<?php

use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Services\Order\OrderItemTrackingService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $service = app(OrderItemTrackingService::class);

        OrderItem::query()
            ->with('stages')
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($service) {
                foreach ($items as $item) {
                    try {
                        $service->initialize($item);
                    } catch (\Throwable) {
                        // skip
                    }
                }
            });
    }

    public function down(): void
    {
        // data migration
    }
};
