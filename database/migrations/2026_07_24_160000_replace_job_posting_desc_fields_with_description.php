<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('job_postings', 'description')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->longText('description')->nullable()->after('employment_type');
            });
        }

        if (Schema::hasColumn('job_postings', 'about_role')) {
            $jobs = DB::table('job_postings')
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

                DB::table('job_postings')->where('id', $job->id)->update([
                    'description' => $html ?: null,
                ]);
            }

            Schema::table('job_postings', function (Blueprint $table) {
                $table->dropColumn(['about_role', 'responsibilities', 'tools_skills']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('job_postings', 'about_role')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->longText('about_role')->nullable()->after('employment_type');
                $table->longText('responsibilities')->nullable()->after('about_role');
                $table->longText('tools_skills')->nullable()->after('responsibilities');
            });
        }

        if (Schema::hasColumn('job_postings', 'description')) {
            $jobs = DB::table('job_postings')->select('id', 'description')->get();
            foreach ($jobs as $job) {
                DB::table('job_postings')->where('id', $job->id)->update([
                    'about_role' => $job->description ? strip_tags($job->description) : null,
                ]);
            }

            Schema::table('job_postings', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
