<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_redemptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('checkout_session_id')->nullable()->constrained('checkout_sessions')->nullOnDelete();

            $table->enum('context', ['signup', 'checkout']);

            $table->decimal('order_subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2);

            $table->enum('status', ['reserved', 'applied', 'reversed', 'expired'])->default('reserved');

            $table->timestamp('redeemed_at');
            $table->timestamps();

            $table->index(['discount_id', 'user_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_redemptions');
    }
};
