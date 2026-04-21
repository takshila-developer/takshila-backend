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
        Schema::table('api_usages', function (Blueprint $table) {
            $table->foreign(['account_id'])->references(['id'])->on('accounts')->onUpdate('restrict')->onDelete('set null');
            $table->foreign(['ai_model_id'])->references(['id'])->on('ai_models')->onUpdate('restrict')->onDelete('set null');
            $table->foreign(['product_id'])->references(['id'])->on('products')->onUpdate('restrict')->onDelete('set null');
            $table->foreign(['user_id'])->references(['id'])->on('users')->onUpdate('restrict')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_usages', function (Blueprint $table) {
            $table->dropForeign('api_usages_account_id_foreign');
            $table->dropForeign('api_usages_ai_model_id_foreign');
            $table->dropForeign('api_usages_product_id_foreign');
            $table->dropForeign('api_usages_user_id_foreign');
        });
    }
};
