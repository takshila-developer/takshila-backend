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
        Schema::create('cart', function (Blueprint $table) {
            $table->id();

            // Relationships
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');

            // Customizations / options
            $table->json('product_options')->nullable();

            // Cart values
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('amount', 10, 2);

            // Lifecycle
            $table->enum('status', ['active', 'ordered', 'abandoned'])->default('active');

            // Optional extras
            $table->string('coupon_code')->nullable();
            $table->string('currency', 10)->default('USD');
            $table->boolean('is_gift')->default(false);
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
