<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1️⃣ Add columns back to orders
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number')->nullable()->after('id');
            $table->decimal('amount', 12, 2)->default(0)->after('order_number');
        });

        // 2️⃣ Copy order_number from order_items → orders
        DB::statement("
            UPDATE orders o
            JOIN order_items oi ON oi.order_id = o.id
            SET o.order_number = oi.order_number
        ");

        // 3️⃣ Calculate total amount from items → orders
        DB::statement("
            UPDATE orders o
            JOIN (
                SELECT order_id, SUM(amount) as total
                FROM order_items
                GROUP BY order_id
            ) x ON x.order_id = o.id
            SET o.amount = x.total
        ");

        // 4️⃣ Remove from order_items
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['order_number']);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('order_number')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['order_number', 'amount']);
        });
    }
};