<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'careers';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        if (! $schema->hasColumn('job_postings', 'wfh')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->string('wfh', 32)->default('office')->after('country');
            });
        }

        if (! $this->indexExists('job_postings', 'job_postings_wfh_index')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->index('wfh');
            });
        }

        DB::connection($this->connection)
            ->table('job_postings')
            ->where('country', 'remote')
            ->update([
                'wfh' => 'remote',
                'country' => 'us',
            ]);
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);

        DB::connection($this->connection)
            ->table('job_postings')
            ->where('wfh', 'remote')
            ->update(['country' => 'remote']);

        if ($this->indexExists('job_postings', 'job_postings_wfh_index')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->dropIndex(['wfh']);
            });
        }

        if ($schema->hasColumn('job_postings', 'wfh')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->dropColumn('wfh');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(
            DB::connection($this->connection)
                ->select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])
        )->isNotEmpty();
    }
};
