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

        // 1. Drop any foreign key constraints on order_id (the composite index
        //    that includes order_id is used by MySQL to enforce the FK, so we
        //    cannot drop the index until the FK is gone).
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'order_submissions'
              AND COLUMN_NAME = 'order_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($foreignKeys as $fk) {
            DB::statement("ALTER TABLE order_submissions DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        // 2. Drop any indexes that start with order_id (covers the composite
        //    index regardless of the auto-generated suffix Laravel chose).
        $indexes = DB::select("
            SELECT DISTINCT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'order_submissions'
              AND COLUMN_NAME = 'order_id'
              AND INDEX_NAME <> 'PRIMARY'
        ");

        foreach ($indexes as $index) {
            DB::statement("DROP INDEX `{$index->INDEX_NAME}` ON order_submissions");
        }

        // 3. Finally drop the column.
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
