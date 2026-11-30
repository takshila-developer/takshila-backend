<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cookie policy version 2 adds the Advertising category; older rows were recorded before it existed.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cookie_consents', function (Blueprint $table) {
            $table->boolean('advertising')->default(false)->after('session_replay');
        });
    }

    public function down(): void
    {
        Schema::table('cookie_consents', function (Blueprint $table) {
            $table->dropColumn('advertising');
        });
    }
};
