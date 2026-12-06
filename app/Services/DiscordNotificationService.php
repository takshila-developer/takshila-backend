<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Posts newly community-uploaded designs to a Discord channel via an incoming webhook.
 */
class DiscordNotificationService
{
    public function __construct(private ImageUrlService $imageUrlService) {}

    public function isConfigured(): bool
    {
        return filled(config('services.discord.community_webhook_url'));
    }

    public function postProductToCommunityFeed(Product $product): bool
    {
        $webhookUrl = config('services.discord.community_webhook_url');

        if (blank($webhookUrl)) {
            return false;
        }

        $metaData = json_decode((string) $product->meta_data, true) ?? [];
        $frontendUrl = rtrim((string) env('API_FRONTEND_URL', 'https://takshila.co'), '/');
        $productUrl = "{$frontendUrl}/product/{$product->id}".($product->slug ? "-{$product->slug}" : '');

        $embed = [
            'title' => $product->name ?: 'New community design',
            'url' => $productUrl,
            'description' => (string) ($metaData['description'] ?? ''),
            'color' => 0xC09435,
            'image' => ['url' => $this->imageUrlService->getProductImageUrl($product)],
            'author' => ['name' => $product->user?->name ?? 'A Takshila artisan'],
            'fields' => array_values(array_filter([
                isset($metaData['goldKarat'])
                    ? ['name' => 'Gold', 'value' => trim($metaData['goldKarat'].' '.($metaData['goldType'] ?? '')), 'inline' => true]
                    : null,
                isset($metaData['stoneType'])
                    ? ['name' => 'Stone', 'value' => (string) $metaData['stoneType'], 'inline' => true]
                    : null,
                $product->price
                    ? ['name' => 'Price', 'value' => '$'.number_format((float) $product->price, 2), 'inline' => true]
                    : null,
            ])),
        ];

        try {
            $response = Http::timeout(10)->post($webhookUrl, [
                'username' => 'Takshila Community',
                'embeds' => [$embed],
            ]);

            if ($response->failed()) {
                Log::error('Discord community webhook failed', [
                    'product_id' => $product->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Discord community webhook error', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
