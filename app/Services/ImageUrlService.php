<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ImageUrlService
{
    private $s3Service;

    public function __construct()
    {
        $this->s3Service = new S3StorageService();
    }

    /**
     * Get the correct URL for an image path
     * Handles both S3 and local storage paths
     */
    public function getImageUrl(string $imagePath): string
    {
        if (empty($imagePath)) {
            return env('ASSET_URL') . '/assets/images/no-image.jpeg';
        }

        try {
            // If path starts with 'storage/', it's a local path
            if (str_starts_with($imagePath, 'storage/')) {
                return env('ASSET_URL') . '/' . $imagePath;
            }

            // If path starts with 'http', it's already a full URL
            if (str_starts_with($imagePath, 'http')) {
                return $imagePath;
            }

            // If path starts with 'designs/', 'uploads/', 'orders/', or 'blogs/', it might be S3
            if (
                str_starts_with($imagePath, 'designs/') ||
                str_starts_with($imagePath, 'uploads/') ||
                str_starts_with($imagePath, 'orders/') ||
                str_starts_with($imagePath, 'blogs/')
            ) {

                // Try to get URL from S3 first
                if ($this->s3Service->isS3Available()) {
                    try {
                        return $this->s3Service->getFileUrl($imagePath, 's3');
                    } catch (\Exception $e) {
                        // Fallback to local storage
                    }
                }

                // Fallback to local storage
                return env('ASSET_URL') . '/storage/' . $imagePath;
            }

            // Default fallback
            return env('ASSET_URL') . '/storage/' . $imagePath;

        } catch (\Exception $e) {
            Log::error('Failed to generate image URL', [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);

            return env('ASSET_URL') . '/assets/images/no-image.jpeg';
        }
    }

    /**
     * Get multiple image URLs from a JSON array
     */
    public function getImageUrls(array $images): array
    {
        $urls = [];

        foreach ($images as $key => $path) {
            $urls[$key] = $this->getImageUrl($this->resolveStoredPath($path));
        }

        return $urls;
    }

    /**
     * @param  string|array{url?: string, type?: string}  $entry
     */
    public function resolveStoredPath(mixed $entry): string
    {
        if (is_array($entry)) {
            return (string) ($entry['url'] ?? '');
        }

        return is_string($entry) ? $entry : '';
    }

    /**
     * Get image URL from product images JSON
     */
    public function getProductImageUrl($product, string $imageKey = 'image_1'): string
    {
        if (!$product) {
            return env('ASSET_URL') . '/assets/images/no-image.jpeg';
        }

        $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;

        if (! is_array($images)) {
            return env('ASSET_URL').'/assets/images/no-image.jpeg';
        }

        $entry = $images[$imageKey] ?? $images['media_1'] ?? reset($images);

        if ($entry === false || $entry === null) {
            return env('ASSET_URL').'/assets/images/no-image.jpeg';
        }

        return $this->getImageUrl($this->resolveStoredPath($entry));
    }

    /**
     * Get all image URLs from product
     */
    public function getProductImageUrls($product): array
    {
        if (!$product) {
            return ['image_1' => env('ASSET_URL') . '/assets/images/no-image.jpeg'];
        }

        $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;

        if (!is_array($images)) {
            return ['image_1' => env('ASSET_URL') . '/assets/images/no-image.jpeg'];
        }

        return $this->getImageUrls($images);
    }
}
