<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Tag;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProductTaggingService
{
    /**
     * Check whether external tagging service is enabled.
     */
    public function isEnabled(): bool
    {
        return (bool) config('services.product_tagging.enabled', false);
    }

    /**
     * Fetch tags from external API and assign them to the product.
     *
     * @return bool True when at least one tag is assigned.
     */
    public function assignTagsFromPrompt(Product $product, string $prompt): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $prompt = trim($prompt);
        if ($prompt === '') {
            return false;
        }

        $endpoint = trim((string) config('services.product_tagging.endpoint', ''));
        if ($endpoint === '') {
            Log::warning('ProductTaggingService endpoint is empty while enabled');
            return false;
        }

        try {
            $response = Http::timeout((int) config('services.product_tagging.timeout', 10))
                ->post($endpoint, [
                    'prompt' => $prompt,
                ]);

            if (!$response->successful()) {
                Log::warning('ProductTaggingService request failed', [
                    'status' => $response->status(),
                    'endpoint' => $endpoint,
                    'body' => $response->body(),
                ]);
                return false;
            }

            $tags = $this->extractTagNames($response->json());
            if ($tags === []) {
                return false;
            }

            $syncData = [];
            foreach ($tags as $name) {
                $slug = Str::slug($name, '');
                if ($slug === '') {
                    continue;
                }

                $tag = Tag::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'slug' => $slug,
                        'is_active' => true,
                    ]
                );

                $syncData[$tag->id] = ['source' => 'ai'];
            }

            if ($syncData === []) {
                return false;
            }

            $product->tags()->syncWithoutDetaching($syncData);
            return true;
        } catch (\Throwable $e) {
            Log::warning('ProductTaggingService exception', [
                'product_id' => $product->id,
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * @param mixed $payload
     * @return array<int, string>
     */
    private function extractTagNames($payload): array
    {
        $candidates = [];

        if (is_array($payload)) {
            if (isset($payload['tags'])) {
                $candidates = is_array($payload['tags']) ? $payload['tags'] : [];
            } elseif (isset($payload['data']['tags']) && is_array($payload['data']['tags'])) {
                $candidates = $payload['data']['tags'];
            } else {
                $candidates = $payload;
            }
        }

        $names = [];
        foreach ($candidates as $item) {
            if (is_string($item)) {
                $name = trim($item);
                if ($name !== '') {
                    $names[] = $name;
                }
                continue;
            }

            if (!is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? $item['tag'] ?? $item['label'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }
}
