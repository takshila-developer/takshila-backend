<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('affiliate_account_id')->constrained('affiliate_accounts')->cascadeOnDelete();
            $table->foreignId('affiliate_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('redemption_id')->nullable()->constrained('discount_redemptions')->nullOnDelete();

            $table->decimal('order_subtotal', 12, 2);
            $table->decimal('commission_base', 12, 2);

            $table->enum('commission_type', ['percentage', 'fixed_amount']);
            $table->decimal('commission_rate', 12, 2);
            $table->decimal('commission_amount', 12, 2);

            $table->string('currency', 10);

            $table->enum('status', [
                'pending',
                'approved',
                'paid',
                'reversed',
                'cancelled',
            ])->default('pending');

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payout_reference')->nullable();

            $table->timestamps();

            $table->index(['affiliate_account_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
    }
};
