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

        if ($schema->hasTable('job_applications')) {
            return;
        }

        $schema->create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->string('application_number')->unique();
            $table->string('status', 32)->default('submitted');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('current_location');
            $table->string('experience');
            $table->string('current_ctc');
            $table->string('expected_ctc');
            $table->string('notice_period');
            $table->text('portfolio_links')->nullable();
            $table->string('resume_path');
            $table->string('cover_letter_path')->nullable();
            $table->text('admin_notes')->nullable();
            // User IDs live on the main DB — no cross-database FK.
            $table->unsignedBigInteger('reviewed_by')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['job_posting_id', 'status']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('job_applications');
    }
};
