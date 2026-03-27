<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Profile basics
            $table->string('banner')->nullable()->after('password');
            $table->text('bio')->nullable()->after('banner');
            $table->string('intro_video')->nullable()->after('bio');
        
            // Flexible social links (BEST practice)
            $table->json('social_links')->nullable()->after('intro_video');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
