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
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type')->nullable()->after('id');
            $table->string('product_category')->nullable()->after('product_type');
            $table->decimal('hotmeter_score', 8, 2)->default(0)->after('product_category');
            $table->unsignedInteger('likes_count')->default(0)->after('hotmeter_score');
            $table->decimal('avg_rating', 3, 2)->default(0)->after('likes_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'product_type',
                'product_category',
                'hotmeter_score',
                'likes_count',
                'avg_rating',
            ]);
        });
    }
};
