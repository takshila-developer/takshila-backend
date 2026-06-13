<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('engagements')) {
            Schema::create('engagements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->morphs('engageable');
                $table->enum('type', ['like', 'comment', 'rating']);
                $table->text('comment')->nullable();
                $table->decimal('rating', 3, 1)->nullable();
                $table->timestamps();

                $table->index(['engageable_type', 'engageable_id', 'type'], 'engagements_engageable_type_index');
                $table->index(['user_id', 'engageable_type', 'type'], 'engagements_user_type_index');
            });
        }

        if (! Schema::hasTable('product_engagements')) {
            return;
        }

        $validUserIds = DB::table('users')->pluck('id')->all();
        $validUserLookup = array_fill_keys($validUserIds, true);

        $validProductIds = DB::table('products')->pluck('id')->all();
        $validProductLookup = array_fill_keys($validProductIds, true);

        if (DB::table('engagements')->where('engageable_type', 'product')->exists()) {
            Schema::dropIfExists('product_engagements');

            return;
        }

        $rows = DB::table('product_engagements')->orderBy('id')->get();

        foreach ($rows as $row) {
            if (! isset($validUserLookup[$row->user_id]) || ! isset($validProductLookup[$row->product_id])) {
                continue;
            }

            DB::table('engagements')->insert([
                'user_id' => $row->user_id,
                'engageable_type' => 'product',
                'engageable_id' => $row->product_id,
                'type' => $row->type,
                'comment' => $row->comment,
                'rating' => $row->rating,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        Schema::dropIfExists('product_engagements');
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_engagements')) {
            Schema::create('product_engagements', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('product_id');
                $table->enum('type', ['like', 'comment', 'rating']);
                $table->text('comment')->nullable();
                $table->decimal('rating', 3, 1)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('engagements')) {
            $rows = DB::table('engagements')
                ->where('engageable_type', 'product')
                ->orderBy('id')
                ->get();

            foreach ($rows as $row) {
                DB::table('product_engagements')->insert([
                    'user_id' => $row->user_id,
                    'product_id' => $row->engageable_id,
                    'type' => $row->type,
                    'comment' => $row->comment,
                    'rating' => $row->rating,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
        }

        Schema::dropIfExists('engagements');
    }
};
