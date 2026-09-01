<?php

use App\Support\UserPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Commission = affiliate role 1% only. No separate account "default" rate.
        if (Schema::hasColumn('roles', 'affiliate_bonus_percentage')) {
            DB::table('roles')
                ->where('guard_name', UserPermissions::GUARD)
                ->update(['affiliate_bonus_percentage' => 0]);

            DB::table('roles')
                ->where('guard_name', UserPermissions::GUARD)
                ->where('name', UserPermissions::AFFILIATE_ROLE)
                ->update(['affiliate_bonus_percentage' => 1]);
        }

        DB::table('affiliate_accounts')
            ->where('default_commission_type', 'percentage')
            ->update(['default_commission_value' => 0]);

        DB::table('discounts')
            ->where('kind', 'affiliate')
            ->where('commission_type', 'percentage')
            ->update(['commission_value' => null]);
    }

    public function down(): void
    {
        // Non-destructive.
    }
};
