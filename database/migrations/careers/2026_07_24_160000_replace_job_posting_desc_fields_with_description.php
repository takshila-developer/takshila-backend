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
        $db = DB::connection($this->connection);

        if (! $schema->hasColumn('job_postings', 'description')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->longText('description')->nullable()->after('employment_type');
            });
        }

        if ($schema->hasColumn('job_postings', 'about_role')) {
            $jobs = $db->table('job_postings')
                ->select('id', 'about_role', 'responsibilities', 'tools_skills')
                ->get();

            foreach ($jobs as $job) {
                $parts = array_filter([
                    $job->about_role,
                    $job->responsibilities,
                    $job->tools_skills,
                ]);

                $html = collect($parts)
                    ->map(fn ($part) => '<p>' . e($part) . '</p>')
                    ->implode('');

                $db->table('job_postings')->where('id', $job->id)->update([
                    'description' => $html ?: null,
                ]);
            }

            $schema->table('job_postings', function (Blueprint $table) {
                $table->dropColumn(['about_role', 'responsibilities', 'tools_skills']);
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);
        $db = DB::connection($this->connection);

        if (! $schema->hasColumn('job_postings', 'about_role')) {
            $schema->table('job_postings', function (Blueprint $table) {
                $table->longText('about_role')->nullable()->after('employment_type');
                $table->longText('responsibilities')->nullable()->after('about_role');
                $table->longText('tools_skills')->nullable()->after('responsibilities');
            });
        }

        if ($schema->hasColumn('job_postings', 'description')) {
            $jobs = $db->table('job_postings')->select('id', 'description')->get();
            foreach ($jobs as $job) {
                $db->table('job_postings')->where('id', $job->id)->update([
                    'about_role' => $job->description ? strip_tags($job->description) : null,
                ]);
            }

            $schema->table('job_postings', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
