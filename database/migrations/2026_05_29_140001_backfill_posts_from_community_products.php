<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Intentionally empty: posts are not backfilled from existing products.
 * New feed posts are created only when artisans opt in (create_post + content media).
 */
return new class extends Migration
{
    public function up(): void
    {
        // No backfill.
    }

    public function down(): void
    {
        // Nothing to reverse.
    }
};
