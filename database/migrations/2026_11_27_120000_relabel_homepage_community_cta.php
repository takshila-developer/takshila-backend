<?php

use App\Models\CmsSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// TAK-146: the homepage community CTA opens /shop (there is no community page), so its label says so.
// Only the untouched default label is replaced, so other admin edits are kept.
return new class extends Migration
{
    private const OLD_LABEL = 'Explore community designs';

    private const NEW_LABEL = 'Browse the shop';

    public function up(): void
    {
        $this->replaceLabel(self::OLD_LABEL, self::NEW_LABEL);
    }

    public function down(): void
    {
        $this->replaceLabel(self::NEW_LABEL, self::OLD_LABEL);
    }

    private function replaceLabel(string $from, string $to): void
    {
        DB::table('cms_sections')->where('section_key', 'press_community')->get(['id', 'page', 'data'])->each(
            function (object $row) use ($from, $to): void {
                $data = json_decode((string) $row->data, true);
                if (! is_array($data) || ($data['community']['cta_label'] ?? null) !== $from) {
                    return;
                }

                $data['community']['cta_label'] = $to;
                DB::table('cms_sections')->where('id', $row->id)->update([
                    'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                ]);
                CmsSection::forgetPageCache((string) $row->page);
            }
        );
    }
};
