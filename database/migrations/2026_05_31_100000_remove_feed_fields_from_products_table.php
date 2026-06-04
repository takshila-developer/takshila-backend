<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop legacy feed columns from products only.
     * Does not create or sync posts — feed rows come from artisan flows going forward.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'content_media_input')) {
                $table->dropColumn('content_media_input');
            }
            if (Schema::hasColumn('products', 'content_type')) {
                $table->dropColumn('content_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'content_type')) {
                $table->string('content_type')->nullable()->after('product_category');
            }
            if (! Schema::hasColumn('products', 'content_media_input')) {
                $table->string('content_media_input', 16)->nullable()->after('media_input');
            }
        });
    }
};
