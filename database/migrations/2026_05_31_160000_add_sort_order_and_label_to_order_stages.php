<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_stages', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->nullable()->after('stage');
            $table->string('label', 128)->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('order_stages', function (Blueprint $table) {
            $table->dropColumn(['sort_order', 'label']);
        });
    }
};
