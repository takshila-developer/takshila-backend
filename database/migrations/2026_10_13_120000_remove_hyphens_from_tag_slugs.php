<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tag slugs no longer use "-" as a word separator; strips hyphens from existing
// slugs. When that collides with an already hyphen-free duplicate tag, keeps
// whichever of the two has more product/user associations and merges the other in.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        $tags = DB::table('tags')->orderBy('id')->select('id', 'slug')->get();
        $slugToId = $tags->pluck('id', 'slug')->all();

        foreach ($tags as $tag) {
            $newSlug = str_replace('-', '', $tag->slug);

            if ($newSlug === $tag->slug || $newSlug === '') {
                continue;
            }

            $existingId = $slugToId[$newSlug] ?? null;

            if ($existingId === null) {
                DB::table('tags')->where('id', $tag->id)->update(['slug' => $newSlug]);
                $slugToId[$newSlug] = $tag->id;
                continue;
            }

            $tagUsage = DB::table('product_tags')->where('tag_id', $tag->id)->count()
                + DB::table('user_tags')->where('tag_id', $tag->id)->count();
            $existingUsage = DB::table('product_tags')->where('tag_id', $existingId)->count()
                + DB::table('user_tags')->where('tag_id', $existingId)->count();

            $keepId = $tagUsage >= $existingUsage ? $tag->id : $existingId;
            $dropId = $keepId === $tag->id ? $existingId : $tag->id;

            $keepProductIds = DB::table('product_tags')->where('tag_id', $keepId)->pluck('product_id')->all();
            DB::table('product_tags')
                ->where('tag_id', $dropId)
                ->whereNotIn('product_id', $keepProductIds)
                ->update(['tag_id' => $keepId]);

            $keepUserIds = DB::table('user_tags')->where('tag_id', $keepId)->pluck('user_id')->all();
            DB::table('user_tags')
                ->where('tag_id', $dropId)
                ->whereNotIn('user_id', $keepUserIds)
                ->update(['tag_id' => $keepId]);

            // FK is ON DELETE CASCADE, drops any leftover (conflicting) pivot rows too.
            DB::table('tags')->where('id', $dropId)->delete();
            DB::table('tags')->where('id', $keepId)->update(['slug' => $newSlug]);
            $slugToId[$newSlug] = $keepId;
        }

        Schema::table('tags', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        // Irreversible: hyphen positions and merged duplicate tags are not recoverable.
    }
};
