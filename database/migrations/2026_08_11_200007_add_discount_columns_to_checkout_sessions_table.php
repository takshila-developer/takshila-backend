<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkout_sessions', function (Blueprint $table) {
            $table->decimal('subtotal_amount', 12, 2)->nullable()->after('total_amount');
            $table->foreignId('discount_id')->nullable()->after('subtotal_amount')->constrained('discounts')->nullOnDelete();
            $table->string('discount_code')->nullable()->after('discount_id');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('discount_code');
            $table->string('affiliate_ref')->nullable()->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('checkout_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_id');
            $table->dropColumn([
                'subtotal_amount',
                'discount_code',
                'discount_amount',
                'affiliate_ref',
            ]);
        });
    }
};
