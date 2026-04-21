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
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('product_type')->nullable();
            $table->string('product_category')->nullable();
            $table->decimal('hotmeter_score')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->decimal('avg_rating', 3)->default(0);
            $table->string('name');
            $table->text('details')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->longText('meta_data')->nullable();
            $table->longText('images')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('price', 10)->default(0);
            $table->boolean('is_community_uploaded')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
