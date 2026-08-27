<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allow referral-lifetime commissions with no promo on the order.
        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->dropForeign(['discount_id']);
        });

        DB::statement('ALTER TABLE affiliate_commissions MODIFY discount_id BIGINT UNSIGNED NULL');

        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->foreign('discount_id')
                ->references('id')
                ->on('discounts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->dropForeign(['discount_id']);
        });

        DB::table('affiliate_commissions')->whereNull('discount_id')->delete();

        DB::statement('ALTER TABLE affiliate_commissions MODIFY discount_id BIGINT UNSIGNED NOT NULL');

        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->foreign('discount_id')
                ->references('id')
                ->on('discounts')
                ->cascadeOnDelete();
        });
    }
};
