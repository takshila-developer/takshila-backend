<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('referred_by_user_id')->nullable()->after('facebook_id')->constrained('users')->nullOnDelete();
            $table->timestamp('referral_attributed_at')->nullable()->after('referred_by_user_id');
            $table->foreignId('signup_discount_id')->nullable()->after('referral_attributed_at')->constrained('discounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
            $table->dropConstrainedForeignId('signup_discount_id');
            $table->dropColumn('referral_attributed_at');
        });
    }
};
