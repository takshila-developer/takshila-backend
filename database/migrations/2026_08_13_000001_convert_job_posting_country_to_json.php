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
            $table->json('countries')->nullable()->after('location');
        });

        $codeMap = [
            'us' => 'us',
            'india' => 'in',
            'uk' => 'gb',
            'in' => 'in',
            'gb' => 'gb',
        ];

        $rows = DB::connection($this->connection)->table('job_postings')->select('id', 'country')->get();

        foreach ($rows as $row) {
            $raw = is_string($row->country) ? trim($row->country) : '';
            $decoded = json_decode($raw, true);

            if (is_array($decoded)) {
                $codes = array_values(array_filter($decoded, fn ($code) => is_string($code) && $code !== ''));
            } else {
                $mapped = $codeMap[strtolower($raw)] ?? strtolower($raw);
                $codes = $mapped !== '' ? [$mapped] : [];
            }

            DB::connection($this->connection)->table('job_postings')
                ->where('id', $row->id)
                ->update(['countries' => json_encode(array_values(array_unique($codes)))]);
        }

        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->dropIndex(['country']);
            $table->dropColumn('country');
        });

        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->renameColumn('countries', 'country');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->string('country_legacy', 32)->nullable()->after('location');
        });

        $rows = DB::connection($this->connection)->table('job_postings')->select('id', 'country')->get();

        foreach ($rows as $row) {
            $decoded = json_decode($row->country ?? '[]', true);
            $first = is_array($decoded) && isset($decoded[0]) ? (string) $decoded[0] : 'us';

            $legacyMap = [
                'in' => 'india',
                'gb' => 'uk',
            ];
            $legacy = $legacyMap[$first] ?? $first;

            DB::connection($this->connection)->table('job_postings')
                ->where('id', $row->id)
                ->update(['country_legacy' => $legacy]);
        }

        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->dropColumn('country');
        });

        Schema::connection($this->connection)->table('job_postings', function (Blueprint $table) {
            $table->renameColumn('country_legacy', 'country');
            $table->index('country');
        });
    }
};
