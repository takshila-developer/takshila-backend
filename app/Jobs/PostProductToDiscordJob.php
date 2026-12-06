<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\DiscordNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Posts a community-uploaded product to Discord in the background so the
 * publish request (admin toggle or artisan API) doesn't wait on the webhook call.
 */
class PostProductToDiscordJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 15, 30];

    public function __construct(public Product $product) {}

    public function handle(DiscordNotificationService $discord): void
    {
        $discord->postProductToCommunityFeed($this->product);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('PostProductToDiscordJob: failed', [
            'product_id' => $this->product->id,
            'error' => $e->getMessage(),
        ]);
    }
}
