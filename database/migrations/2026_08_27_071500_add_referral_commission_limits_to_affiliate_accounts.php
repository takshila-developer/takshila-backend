<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $months = (int) config('affiliate.referral_commission_months', 0);
        $maxOrders = (int) config('affiliate.referral_commission_max_orders', 3);
        $maxAmount = (float) config('affiliate.referral_commission_max_amount', 0);

        Schema::table('affiliate_accounts', function (Blueprint $table) use ($months, $maxOrders, $maxAmount) {
            $table->unsignedInteger('referral_commission_months')->default($months)->after('lifetime_sales');
            $table->unsignedInteger('referral_commission_max_orders')->default($maxOrders)->after('referral_commission_months');
            $table->decimal('referral_commission_max_amount', 12, 2)->default($maxAmount)->after('referral_commission_max_orders');
        });

        // Ensure existing rows match current code defaults (in case DB default differs).
        DB::table('affiliate_accounts')->update([
            'referral_commission_months' => $months,
            'referral_commission_max_orders' => $maxOrders,
            'referral_commission_max_amount' => $maxAmount,
        ]);
    }

    public function down(): void
    {
        Schema::table('affiliate_accounts', function (Blueprint $table) {
            $table->dropColumn([
                'referral_commission_months',
                'referral_commission_max_orders',
                'referral_commission_max_amount',
            ]);
        });
    }
};
