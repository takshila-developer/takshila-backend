<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'careers';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        if ($schema->hasTable('job_postings')) {
            return;
        }

        $schema->create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('department');
            $table->string('location');
            $table->string('country', 32);
            $table->string('employment_type', 32);
            $table->longText('description')->nullable();
            $table->string('hero_image')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
            $table->index('department');
            $table->index('country');
            $table->index('employment_type');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('job_postings');
    }
};
