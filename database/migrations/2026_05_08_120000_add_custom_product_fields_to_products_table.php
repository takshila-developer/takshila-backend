<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'content_type')) {
                $table->string('content_type', 255)->nullable()->after('product_category');
            }
            if (! Schema::hasColumn('products', 'media_input')) {
                $table->string('media_input', 16)->nullable()->after('content_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'media_input')) {
                $table->dropColumn('media_input');
            }
            if (Schema::hasColumn('products', 'content_type')) {
                $table->dropColumn('content_type');
            }
        });
    }
};
