<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every image provider in the studio chain renders the same shape and size (3:4, about 1K), so a
 * round never mixes sizes and a fallback image is not a 4 MB 1536x2048 PNG. Timeouts match the
 * studio's 45 s per call: a provider that is slower than that is skipped for the next one.
 * OpenAI quality is set for drafts (it was not sent before, so the API chose).
 */
return new class extends Migration
{
    private const SETTINGS = [
        'gemini' => ['timeout_seconds' => 45, 'max_retries' => 2],
        'openai' => ['size' => '960x1280', 'quality' => 'medium', 'timeout_seconds' => 45, 'max_retries' => 2],
        'flux' => ['width' => 960, 'height' => 1280, 'max_poll_seconds' => 45, 'submit_timeout_seconds' => 20],
    ];

    private const BEFORE = [
        'gemini' => ['timeout_seconds' => 120, 'max_retries' => 3],
        'openai' => ['size' => '1536x2048', 'quality' => null, 'timeout_seconds' => 90, 'max_retries' => 3],
        'flux' => ['width' => 1536, 'height' => 2048, 'max_poll_seconds' => 300, 'submit_timeout_seconds' => 120],
    ];

    public function up(): void
    {
        $this->apply(self::SETTINGS, true);
    }

    public function down(): void
    {
        $this->apply(self::BEFORE, false);
    }

    /**
     * @param  array<string, array<string, mixed>>  $settings
     */
    private function apply(array $settings, bool $up): void
    {
        $rows = DB::table('ai_models')
            ->join('providers', 'providers.id', '=', 'ai_models.provider_id')
            ->where('ai_models.type', 'image')
            ->select('ai_models.id', 'ai_models.config', 'providers.code')
            ->get();

        foreach ($rows as $row) {
            $code = strtolower((string) $row->code);
            $code = $code === 'google' ? 'gemini' : ($code === 'bfl' ? 'flux' : $code);
            if (! isset($settings[$code])) {
                continue;
            }
            $config = json_decode((string) $row->config, true);
            $config = is_array($config) ? $config : [];
            foreach ($settings[$code] as $key => $value) {
                if ($value === null) {
                    unset($config[$key]);
                } else {
                    $config[$key] = $value;
                }
            }
            if ($code === 'gemini' && $up) {
                $config['generationConfig'] = array_replace_recursive(
                    is_array($config['generationConfig'] ?? null) ? $config['generationConfig'] : [],
                    ['imageConfig' => ['imageSize' => '1K', 'aspectRatio' => '3:4'], 'responseModalities' => ['TEXT', 'IMAGE']],
                );
            }
            DB::table('ai_models')->where('id', $row->id)->update(['config' => json_encode($config)]);
        }
    }
};
