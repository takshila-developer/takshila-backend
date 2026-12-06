<?php

use App\Support\BlockRegistry;
use App\Support\BlogSectionRenderer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $renderer = new BlogSectionRenderer();

        DB::table('blogs')
            ->whereNotNull('sections')
            ->orderBy('id')
            ->get(['id', 'sections'])
            ->each(function (object $blog) use ($renderer): void {
                $sections = is_array($blog->sections)
                    ? $blog->sections
                    : json_decode((string) $blog->sections, true);

                if (! is_array($sections)) {
                    return;
                }

                $sections = BlockRegistry::normalizeSections($sections);
                DB::table('blogs')->where('id', $blog->id)->update([
                    'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'content' => $renderer->render($sections),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        $renderer = new BlogSectionRenderer();

        DB::table('blogs')
            ->whereNotNull('sections')
            ->orderBy('id')
            ->get(['id', 'sections'])
            ->each(function (object $blog) use ($renderer): void {
                $sections = is_array($blog->sections)
                    ? $blog->sections
                    : json_decode((string) $blog->sections, true);

                if (! is_array($sections)) {
                    return;
                }

                $legacySections = [];
                $ctaIndex = 0;
                foreach ($sections as $section) {
                    if (! is_array($section)) {
                        continue;
                    }

                    $ctas = [];
                    $blocks = [];
                    foreach ($section['blocks'] ?? [] as $block) {
                        if (is_array($block) && ($block['type'] ?? null) === 'cta') {
                            $ctas[] = $block;
                            continue;
                        }
                        $blocks[] = $block;
                    }

                    unset($section['type']);
                    $section['blocks'] = $blocks;
                    $legacySections[] = $section;

                    foreach ($ctas as $cta) {
                        $legacySections[] = $cta + ['anchor' => 'right-cta-'.(++$ctaIndex)];
                    }
                }

                DB::table('blogs')->where('id', $blog->id)->update([
                    'sections' => json_encode($legacySections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'content' => $renderer->render($legacySections),
                    'updated_at' => now(),
                ]);
            });
    }
};
