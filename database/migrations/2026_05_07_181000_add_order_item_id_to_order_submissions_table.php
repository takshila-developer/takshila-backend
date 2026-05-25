<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_submissions', 'order_item_id')) {
            Schema::table('order_submissions', function (Blueprint $table) {
                $table->unsignedBigInteger('order_item_id')->nullable()->after('id');
                $table->index(['order_item_id', 'order_stage_id', 'type', 'status'], 'order_submissions_item_stage_type_status_idx');
            });
        }

        /*
         * Primary backfill: order_submissions.order_stage_id → order_stages.id
         * Copy order_stages.order_item_id onto the submission.
         */
        DB::statement("
            UPDATE order_submissions os
            INNER JOIN order_stages ost ON ost.id = os.order_stage_id
            SET os.order_item_id = ost.order_item_id
            WHERE os.order_stage_id IS NOT NULL
              AND ost.order_item_id IS NOT NULL
              AND (os.order_item_id IS NULL OR os.order_item_id <> ost.order_item_id)
        ");

        /*
         * Legacy rows (orders_expansion deleted old order_stages): order_stage_id is orphaned.
         * Re-link stage + item for single-item orders only (avoids ambiguous multi-item joins).
         */
        if (Schema::hasColumn('order_submissions', 'order_id')) {
            DB::statement("
                UPDATE order_submissions os
                INNER JOIN (
                    SELECT order_id
                    FROM order_items
                    GROUP BY order_id
                    HAVING COUNT(*) = 1
                ) single_order ON single_order.order_id = os.order_id
                INNER JOIN order_items oi ON oi.order_id = os.order_id
                INNER JOIN order_stages ost ON ost.order_item_id = oi.id
                    AND ost.stage COLLATE utf8mb4_unicode_ci = (
                        CASE os.type COLLATE utf8mb4_unicode_ci
                            WHEN 'cad' THEN 'cad_approved'
                            WHEN 'ring_status' THEN 'ring_in_production'
                            ELSE os.type
                        END
                    ) COLLATE utf8mb4_unicode_ci
                LEFT JOIN order_stages broken ON broken.id = os.order_stage_id
                SET os.order_item_id = ost.order_item_id,
                    os.order_stage_id = ost.id
                WHERE os.order_item_id IS NULL
                  AND os.order_id IS NOT NULL
                  AND broken.id IS NULL
            ");
        }
    }

    public function down(): void
    {
        Schema::table('order_submissions', function (Blueprint $table) {
            $table->dropIndex('order_submissions_item_stage_type_status_idx');
            $table->dropColumn('order_item_id');
        });
    }
};
