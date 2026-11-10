<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('gift_options')->nullable()->after('additional_details');
            $table->decimal('gift_packaging_fee', 12, 2)->default(0)->after('gift_options');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['gift_options', 'gift_packaging_fee']);
        });
    }
};
