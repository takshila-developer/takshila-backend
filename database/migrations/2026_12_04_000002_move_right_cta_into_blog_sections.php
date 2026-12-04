<?php

use App\Support\BlockRegistry;
use App\Support\BlogSectionRenderer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('blogs', 'right_cta_section')) {
            return;
        }

        $renderer = new BlogSectionRenderer();

        DB::table('blogs')
            ->whereNotNull('right_cta_section')
            ->orderBy('id')
            ->get(['id', 'right_cta_section', 'sections', 'content'])
            ->each(function (object $blog) use ($renderer): void {
                $cta = is_array($blog->right_cta_section)
                    ? $blog->right_cta_section
                    : json_decode((string) $blog->right_cta_section, true);

                if (! is_array($cta)) {
                    return;
                }

                $ctaSection = [
                    'type' => 'cta',
                    'title' => $cta['title'] ?? '',
                    'text' => $cta['text'] ?? '',
                    'button' => $cta['button'] ?? '',
                    'href' => $cta['href'] ?? '',
                ];
                $normalizedCta = BlockRegistry::normalizeSections([$ctaSection]);
                if ($normalizedCta === []) {
                    return;
                }

                if ($blog->sections !== null) {
                    $sections = is_array($blog->sections)
                        ? $blog->sections
                        : json_decode((string) $blog->sections, true);
                    $sections = is_array($sections) ? $sections : [];
                    $sections[] = $ctaSection;
                    $sections = BlockRegistry::normalizeSections($sections);

                    DB::table('blogs')->where('id', $blog->id)->update([
                        'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'content' => $renderer->render($sections),
                        'updated_at' => now(),
                    ]);

                    return;
                }

                $content = rtrim((string) $blog->content);
                DB::table('blogs')->where('id', $blog->id)->update([
                    'content' => $content.($content === '' ? '' : "\n").$renderer->render($normalizedCta),
                    'updated_at' => now(),
                ]);
            });

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn('right_cta_section');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('blogs', 'right_cta_section')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->json('right_cta_section')->nullable();
            });
        }
    }
};
