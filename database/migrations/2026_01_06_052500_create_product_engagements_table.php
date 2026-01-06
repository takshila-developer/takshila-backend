<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_engagements', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');

            $table->enum('type', ['like', 'comment', 'rating']);

            $table->text('comment')->nullable();
            $table->decimal('rating', 3, 1)->nullable(); // Allows 1.0 to 10.0 with 1 decimal place

            $table->timestamps();

            // one like or rating per user per product
            $table->unique(['user_id', 'product_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_engagements');
    }
};
