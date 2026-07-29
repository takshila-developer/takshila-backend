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
        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->string('wfh', 32)->default('office')->after('country');
            $table->index('wfh');
        });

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
        DB::connection($this->connection)
            ->table('job_postings')
            ->where('wfh', 'remote')
            ->update(['country' => 'remote']);

        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->dropIndex(['wfh']);
            $table->dropColumn('wfh');
        });
    }
};
