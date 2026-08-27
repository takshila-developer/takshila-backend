<?php

use App\Models\OrderStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->timestamp('production_hub_completed_at')->nullable()->after('tracking_pipeline');
        });

        // Preserve access for orders already past In Production (Final Product started/done).
        $finalKeys = array_values(array_unique(array_filter([
            OrderStage::KEY_FINAL_PRODUCT,
            'final_product',
        ])));

        $progressedIds = DB::table('order_stages')
            ->whereIn('stage', $finalKeys)
            ->where(function ($q) {
                $q->whereNotNull('started_at')
                    ->orWhereNotNull('completed_at')
                    ->orWhereIn('status', ['in_progress', 'completed']);
            })
            ->pluck('order_item_id')
            ->unique()
            ->all();

        if ($progressedIds !== []) {
            DB::table('order_items')
                ->whereIn('id', $progressedIds)
                ->whereNull('production_hub_completed_at')
                ->update(['production_hub_completed_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('production_hub_completed_at');
        });
    }
};
