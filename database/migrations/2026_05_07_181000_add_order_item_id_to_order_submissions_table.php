<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_submissions', function (Blueprint $table) {
            $table->unsignedBigInteger('order_item_id')->nullable()->after('id');
            $table->index(['order_item_id', 'order_stage_id', 'type', 'status'], 'order_submissions_item_stage_type_status_idx');
        });

        DB::statement("
            UPDATE order_submissions os
            JOIN order_stages ost ON ost.id = os.order_stage_id
            SET os.order_item_id = ost.order_item_id
            WHERE os.order_item_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('order_submissions', function (Blueprint $table) {
            $table->dropIndex('order_submissions_item_stage_type_status_idx');
            $table->dropColumn('order_item_id');
        });
    }
};
