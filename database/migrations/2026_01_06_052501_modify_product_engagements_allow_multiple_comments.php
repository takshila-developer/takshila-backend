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
        Schema::table('product_engagements', function (Blueprint $table) {
            // Drop the existing unique constraint that prevents multiple comments
            $table->dropUnique(['user_id', 'product_id', 'type']);
            
            // Add unique constraint only for 'like' and 'rating' types
            // Note: MySQL doesn't support partial unique indexes directly,
            // so we'll handle uniqueness in application logic for likes/ratings
            // and allow multiple comments
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_engagements', function (Blueprint $table) {
            // Restore the original unique constraint
            $table->unique(['user_id', 'product_id', 'type']);
        });
    }
};

