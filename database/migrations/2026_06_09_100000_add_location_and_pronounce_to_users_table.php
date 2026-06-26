<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'location')) {
                $table->string('location')->nullable()->after('school');
            }

            if (! Schema::hasColumn('users', 'pronounce')) {
                $table->string('pronounce')->nullable()->after('location');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'pronounce')) {
                $table->dropColumn('pronounce');
            }

            if (Schema::hasColumn('users', 'location')) {
                $table->dropColumn('location');
            }
        });
    }
};
