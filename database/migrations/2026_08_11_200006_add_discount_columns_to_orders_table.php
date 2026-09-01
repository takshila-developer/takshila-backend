<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal_amount', 12, 2)->nullable()->after('amount');
            $table->foreignId('discount_id')->nullable()->after('subtotal_amount')->constrained('discounts')->nullOnDelete();
            $table->string('discount_code')->nullable()->after('discount_id');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_code');
            $table->foreignId('affiliate_user_id')->nullable()->after('discount_amount')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_id');
            $table->dropConstrainedForeignId('affiliate_user_id');
            $table->dropColumn([
                'subtotal_amount',
                'discount_code',
                'discount_amount',
            ]);
        });
    }
};
