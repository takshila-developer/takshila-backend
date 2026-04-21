<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id')->index('orders_product_id_foreign');
            $table->longText('customer_info')->nullable();
            $table->longText('order_info')->nullable();
            $table->json('tracking_info')->nullable();
            $table->longText('shipping_address')->nullable();
            $table->longText('billing_address')->nullable();
            $table->longText('attachments')->nullable();
            $table->text('additional_details')->nullable()->comment('Additional details or special instructions from customer');
            $table->string('payment_status')->default('pending');
            $table->string('stripe_payment_id')->nullable();
            $table->decimal('amount', 10);
            $table->string('order_number')->nullable()->unique();
            $table->timestamps();
            $table->decimal('commission', 10)->default(0);
            $table->decimal('royalties', 10)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
