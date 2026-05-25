<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | STEP 1 — Create order_items
        |--------------------------------------------------------------------------
        */
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');

            $table->string('order_number')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->decimal('commission', 10, 2)->nullable();
            $table->decimal('royalties', 10, 2)->nullable();

            $table->json('order_info')->nullable();
            $table->json('tracking_info')->nullable();

            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        /*
        |--------------------------------------------------------------------------
        | STEP 2 — Copy data from orders → order_items
        |--------------------------------------------------------------------------
        */
        DB::statement("
            INSERT INTO order_items
            (order_id, product_id, order_number, amount, commission, royalties, order_info, tracking_info, created_at, updated_at)
            SELECT
                id,
                product_id,
                order_number,
                amount,
                commission,
                royalties,
                order_info,
                tracking_info,
                created_at,
                updated_at
            FROM orders
        ");

        /*
        |--------------------------------------------------------------------------
        | STEP 3 — Remove product fields from orders
        |--------------------------------------------------------------------------
        */
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn([
                'product_id',
                'order_number',
                'amount',
                'commission',
                'royalties',
                'order_info',
                'tracking_info'
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | STEP 4 — Add order_item_id to order_stages
        |--------------------------------------------------------------------------
        */
        Schema::table('order_stages', function (Blueprint $table) {
            $table->unsignedBigInteger('order_item_id')->nullable()->after('id');
        });

        Schema::table('order_stages', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->change();
        });
        /*
        |--------------------------------------------------------------------------
        | STEP 5 — Duplicate stages per item
        |--------------------------------------------------------------------------
        */
        DB::statement("
            INSERT INTO order_stages
                (stage, status, started_at, completed_at, is_active, order_item_id)
            SELECT
                os.stage,
                os.status,
                os.started_at,
                os.completed_at,
                os.is_active,
                oi.id
            FROM order_stages os
            JOIN order_items oi
                ON oi.order_id = os.order_id
        ");

        DB::statement("DELETE FROM order_stages WHERE order_item_id IS NULL");

        /*
        |--------------------------------------------------------------------------
        | STEP 5b — Re-link submissions to new per-item stages (old stage rows deleted)
        |--------------------------------------------------------------------------
        */
        if (Schema::hasTable('order_submissions') && Schema::hasColumn('order_submissions', 'order_id')) {
            DB::statement("
                UPDATE order_submissions os
                INNER JOIN order_items oi ON oi.order_id = os.order_id
                INNER JOIN order_stages ost ON ost.order_item_id = oi.id
                    AND ost.stage = CASE os.type
                        WHEN 'cad' THEN 'cad_approved'
                        WHEN 'ring_status' THEN 'ring_in_production'
                        ELSE os.type
                    END
                SET os.order_stage_id = ost.id
                WHERE os.order_stage_id IS NOT NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM order_stages s WHERE s.id = os.order_stage_id
                  )
            ");
        }

        /*
        |--------------------------------------------------------------------------
        | STEP 6 — Switch FK from order_id → order_item_id
        |--------------------------------------------------------------------------
        */
        Schema::table('order_stages', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });

        Schema::table('order_stages', function (Blueprint $table) {
            $table->unsignedBigInteger('order_item_id')->nullable(false)->change();
            $table->foreign('order_item_id')
                ->references('id')
                ->on('order_items')
                ->onDelete('cascade');

            $table->dropColumn('order_id');
        });
    }

public function down(): void
{
    /*
    |--------------------------------------------------------------------------
    | STEP 1 — Re-add removed columns to orders
    |--------------------------------------------------------------------------
    */
    Schema::table('orders', function (Blueprint $table) {
        $table->unsignedBigInteger('product_id')->nullable()->after('id');

        $table->string('order_number')->nullable();
        $table->decimal('amount', 10, 2)->nullable();
        $table->decimal('commission', 10, 2)->nullable();
        $table->decimal('royalties', 10, 2)->nullable();

        $table->json('order_info')->nullable();
        $table->json('tracking_info')->nullable();
    });

    /*
    |--------------------------------------------------------------------------
    | STEP 2 — Restore data from order_items → orders
    |--------------------------------------------------------------------------
    */
    DB::statement("
        UPDATE orders o
        JOIN order_items oi ON oi.order_id = o.id
        SET
            o.product_id   = oi.product_id,
            o.order_number = oi.order_number,
            o.amount       = oi.amount,
            o.commission   = oi.commission,
            o.royalties    = oi.royalties,
            o.order_info   = oi.order_info,
            o.tracking_info= oi.tracking_info
    ");

    /*
    |--------------------------------------------------------------------------
    | STEP 3 — Recreate FK on orders.product_id
    |--------------------------------------------------------------------------
    */
    Schema::table('orders', function (Blueprint $table) {
        $table->foreign('product_id')
            ->references('id')
            ->on('products')
            ->onDelete('cascade');
    });

    /*
    |--------------------------------------------------------------------------
    | STEP 4 — Add order_id back to order_stages
    |--------------------------------------------------------------------------
    */
    Schema::table('order_stages', function (Blueprint $table) {
        $table->unsignedBigInteger('order_id')->nullable()->after('id');
    });

    /*
    |--------------------------------------------------------------------------
    | STEP 5 — Restore stages from order_items → orders
    |--------------------------------------------------------------------------
    */
    DB::statement("
        UPDATE order_stages os
        JOIN order_items oi ON oi.id = os.order_item_id
        SET os.order_id = oi.order_id
    ");

    /*
    |--------------------------------------------------------------------------
    | STEP 6 — Restore FK to orders
    |--------------------------------------------------------------------------
    */
    Schema::table('order_stages', function (Blueprint $table) {
        $table->foreign('order_id')
            ->references('id')
            ->on('orders')
            ->onDelete('cascade');
    });

    /*
    |--------------------------------------------------------------------------
    | STEP 7 — Drop FK and column order_item_id
    |--------------------------------------------------------------------------
    */
    Schema::table('order_stages', function (Blueprint $table) {
        $table->dropForeign(['order_item_id']);
        $table->dropColumn('order_item_id');
    });

    /*
    |--------------------------------------------------------------------------
    | STEP 8 — Drop order_items table
    |--------------------------------------------------------------------------
    */
    Schema::dropIfExists('order_items');
}
};