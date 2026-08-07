<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'careers';

    public function up(): void
    {
        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->string('location')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->string('location')->nullable(false)->change();
        });
    }
};
