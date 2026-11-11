<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Contact form is now one name, a topic, an optional order number, and a message.
// Older rows stored a split name. That is copied into name, then fname and lname are removed.
// Phone stays on the table so older messages keep the number, but new submissions do not collect it.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        $hasFname = Schema::hasColumn('contacts', 'fname');
        $hasLname = Schema::hasColumn('contacts', 'lname');

        if (! Schema::hasColumn('contacts', 'name')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('name')->nullable()->after('id');
            });
        }

        if ($hasFname || $hasLname) {
            DB::table('contacts')->orderBy('id')->chunkById(100, function ($rows) use ($hasFname, $hasLname) {
                foreach ($rows as $row) {
                    if (trim((string) ($row->name ?? '')) !== '') {
                        continue;
                    }

                    $parts = [];
                    if ($hasFname) {
                        $parts[] = trim((string) ($row->fname ?? ''));
                    }
                    if ($hasLname) {
                        $parts[] = trim((string) ($row->lname ?? ''));
                    }

                    $name = trim(implode(' ', array_filter($parts, fn ($part) => $part !== '')));
                    if ($name === '') {
                        continue;
                    }

                    DB::table('contacts')->where('id', $row->id)->update(['name' => $name]);
                }
            });
        }

        $columns = [
            'topic' => fn (Blueprint $table) => $table->string('topic', 64)->nullable()->after('email'),
            'order_number' => fn (Blueprint $table) => $table->string('order_number', 64)->nullable()->after('topic'),
            'subject' => fn (Blueprint $table) => $table->string('subject')->nullable()->after('order_number'),
            'page_url' => fn (Blueprint $table) => $table->string('page_url', 2048)->nullable()->after('message'),
        ];

        foreach ($columns as $column => $define) {
            if (Schema::hasColumn('contacts', $column)) {
                continue;
            }

            Schema::table('contacts', function (Blueprint $table) use ($define) {
                $define($table);
            });
        }

        // Phone is no longer collected, but older messages may still have a number on the row.
        $drop = array_values(array_filter(
            ['fname', 'lname'],
            fn (string $column) => Schema::hasColumn('contacts', $column)
        ));

        if ($drop !== []) {
            Schema::table('contacts', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('contacts')) {
            return;
        }

        if (! Schema::hasColumn('contacts', 'fname')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('fname')->nullable()->after('id');
            });
        }
        if (! Schema::hasColumn('contacts', 'lname')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('lname')->nullable()->after('fname');
            });
        }
        if (! Schema::hasColumn('contacts', 'phone')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->string('phone')->nullable();
            });
        }

        if (Schema::hasColumn('contacts', 'name')) {
            DB::table('contacts')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $parts = preg_split('/\s+/', trim((string) ($row->name ?? '')), 2) ?: [];
                    DB::table('contacts')->where('id', $row->id)->update([
                        'fname' => $parts[0] ?? '',
                        'lname' => $parts[1] ?? '',
                    ]);
                }
            });
        }

        $drop = array_values(array_filter(
            ['name', 'topic', 'order_number', 'subject', 'page_url'],
            fn (string $column) => Schema::hasColumn('contacts', $column)
        ));

        if ($drop !== []) {
            Schema::table('contacts', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
