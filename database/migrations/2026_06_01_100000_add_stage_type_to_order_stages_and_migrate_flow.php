<?php

use App\Models\OrderItem;
use App\Models\OrderStage;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderTrackingPipeline;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_PRODUCTION = [
        'diamond_sourced' => 'Diamond Sourced',
        'ring_in_production' => 'In Production',
        'in_production' => 'In Production',
    ];

    private const RENAME = [
        'order_placed' => 'order_confirmed',
        'cad_approved' => 'product_approval',
        'certification' => 'product_verified',
    ];

    public function up(): void
    {
        Schema::table('order_stages', function (Blueprint $table) {
            $table->string('stage_type', 32)->default('system')->after('stage');
        });

        OrderStage::query()->orderBy('id')->chunkById(200, function ($stages) {
            foreach ($stages as $stage) {
                $updates = [];

                if (isset(self::RENAME[$stage->stage])) {
                    $updates['stage'] = self::RENAME[$stage->stage];
                }

                if (isset(self::LEGACY_PRODUCTION[$stage->stage])) {
                    $updates['stage'] = 'production_'.$stage->id;
                    $updates['stage_type'] = OrderStage::TYPE_CUSTOM_PRODUCTION;
                    $updates['label'] = $updates['label'] ?? self::LEGACY_PRODUCTION[$stage->stage];
                    $updates['sort_order'] = $updates['sort_order'] ?? (300 + ($stage->id % 90));
                }

                if ($updates !== []) {
                    $stage->update($updates);
                }
            }
        });

        $service = app(OrderItemTrackingService::class);

        OrderItem::query()
            ->with(['product.category.parent', 'stages'])
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($service) {
                foreach ($items as $item) {
                    try {
                        $item->update(['tracking_pipeline' => 'standard']);
                        $service->initialize($item);
                    } catch (\Throwable) {
                        // skip broken rows
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('order_stages', function (Blueprint $table) {
            $table->dropColumn('stage_type');
        });
    }
};
