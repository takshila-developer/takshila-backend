<?php

use App\Support\UserPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->decimal('affiliate_bonus_percentage', 5, 2)
                ->default(0)
                ->after('guard_name');
        });

        // Web role defaults: artisan (merchant) +2%, others 0%.
        DB::table('roles')
            ->where('guard_name', UserPermissions::GUARD)
            ->where('name', UserPermissions::MERCHANT_ROLE)
            ->update(['affiliate_bonus_percentage' => 2]);

        DB::table('roles')
            ->where('guard_name', UserPermissions::GUARD)
            ->whereIn('name', [
                UserPermissions::CUSTOMER_ROLE,
                UserPermissions::AFFILIATE_ROLE,
            ])
            ->update(['affiliate_bonus_percentage' => 0]);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('affiliate_bonus_percentage');
        });
    }
};
