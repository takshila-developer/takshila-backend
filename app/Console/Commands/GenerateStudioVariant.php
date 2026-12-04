<?php

namespace App\Console\Commands;

use App\Http\Controllers\ImageGenerationController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Makes one Design Studio direction image. The studio starts one of these per direction at the
 * same time, so three directions take about as long as one.
 */
class GenerateStudioVariant extends Command
{
    protected $signature = 'studio:generate-variant {key : cache key of the variant job}';

    protected $description = 'Generate one Design Studio direction image (started by the studio, in parallel)';

    public function handle(ImageGenerationController $images): int
    {
        $key = (string) $this->argument('key');
        Cache::put($key.':result', $images->generateVariantJob($key), now()->addMinutes(10));

        return self::SUCCESS;
    }
}
