<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('credentials');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate minimal credentials table if rollback is needed (matches original migration shape).
        // Run the original 2026_03_22 migration manually if you need full rollback.
    }
};
