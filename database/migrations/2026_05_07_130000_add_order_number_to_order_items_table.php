<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('order_number')->nullable()->after('product_id');
            $table->index('order_number');
        });

        DB::statement("
            UPDATE order_items oi
            JOIN orders o ON o.id = oi.order_id
            SET oi.order_number = o.order_number
            WHERE oi.order_number IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['order_number']);
            $table->dropColumn('order_number');
        });
    }
};
