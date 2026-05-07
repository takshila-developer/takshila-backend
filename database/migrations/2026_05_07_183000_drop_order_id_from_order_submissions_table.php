<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('order_submissions', 'order_id')) {
            return;
        }

        $indexNames = [
            'order_submissions_order_id_order_stage_id_type_status_index',
            'order_submissions_order_id_order_stage_id_type_status_idx',
        ];

        foreach ($indexNames as $indexName) {
            $exists = DB::select("SHOW INDEX FROM order_submissions WHERE Key_name = ?", [$indexName]);
            if (!empty($exists)) {
                DB::statement("DROP INDEX {$indexName} ON order_submissions");
            }
        }

        Schema::table('order_submissions', function (Blueprint $table) {
            $table->dropColumn('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_submissions', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->after('id');
            $table->index(['order_id', 'order_stage_id', 'type', 'status'], 'order_submissions_order_id_order_stage_id_type_status_idx');
        });
    }
};
