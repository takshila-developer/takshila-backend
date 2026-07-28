<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        if (Schema::hasColumn('contacts', 'name')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('fname')->nullable()->after('id');
                $table->string('lname')->nullable()->after('fname');
                $table->text('message')->nullable()->after('phone');
            });

            DB::table('contacts')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $parts = preg_split('/\s+/', trim((string) $row->name), 2);
                    DB::table('contacts')->where('id', $row->id)->update([
                        'fname' => $parts[0] ?? '',
                        'lname' => $parts[1] ?? '',
                    ]);
                }
            });

            Schema::table('contacts', function (Blueprint $table) {
                $table->dropColumn('name');
            });
        } else {
            Schema::table('contacts', function (Blueprint $table) {
                if (! Schema::hasColumn('contacts', 'fname')) {
                    $table->string('fname')->nullable()->after('id');
                }
                if (! Schema::hasColumn('contacts', 'lname')) {
                    $table->string('lname')->nullable()->after('fname');
                }
                if (! Schema::hasColumn('contacts', 'message')) {
                    $table->text('message')->nullable()->after('phone');
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        if (Schema::hasColumn('contacts', 'fname') && ! Schema::hasColumn('contacts', 'name')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('name')->nullable()->after('id');
            });

            DB::table('contacts')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('contacts')->where('id', $row->id)->update([
                        'name' => trim(($row->fname ?? '').' '.($row->lname ?? '')),
                    ]);
                }
            });

            Schema::table('contacts', function (Blueprint $table) {
                $table->dropColumn(['fname', 'lname', 'message']);
            });
        }
    }
};
