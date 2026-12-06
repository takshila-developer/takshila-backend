<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ties every studio model call (chat reading, product description, images) to the design
     * session it was made for, so one query shows which models a design used.
     */
    public function up(): void
    {
        Schema::table('api_usages', function (Blueprint $table) {
            $table->foreignId('design_session_id')
                ->nullable()
                ->after('product_id')
                ->constrained('design_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('api_usages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('design_session_id');
        });
    }
};
