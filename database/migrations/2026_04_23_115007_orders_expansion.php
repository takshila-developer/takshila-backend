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
        // Not implemented (complex rollback not needed for this refactor)
    }
};