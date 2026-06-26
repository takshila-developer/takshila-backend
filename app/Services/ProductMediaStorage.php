<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class ProductMediaStorage
{
    public function __construct(
        private readonly S3StorageService $s3 = new S3StorageService(),
    ) {}

    /**
     * @param  list<UploadedFile>  $files
     * @return array<string, array{url: string, type: string}|string>
     */
    public function storeMany(array $files, string $mediaType): array
    {
        $stored = [];
        $prefix = $mediaType === 'video' ? 'video' : 'img';

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: ($mediaType === 'video' ? 'mp4' : 'jpg'));
            $uniqueName = 'uploaded/'.uniqid($prefix.'_').'_'.time().'.'.$ext;
            $filePath = "designs/uploaded/{$uniqueName}";
            $contents = file_get_contents($file->getRealPath());

            $storageResult = $this->s3->storeFile($filePath, $contents, 'public');

            if (! ($storageResult['success'] ?? false)) {
                Log::error('Product media storage failed', [
                    'error' => $storageResult['error'] ?? 'unknown',
                    'index' => $index,
                ]);
                throw new \RuntimeException('Failed to store media: '.($storageResult['error'] ?? 'unknown'));
            }

            $stored['media_'.($index + 1)] = [
                'url' => $storageResult['url'],
                'type' => $mediaType,
            ];
        }

        return $stored;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return array<string, array{url: string, type: string}>
     */
    public function storeManyWithPrefix(array $files, string $mediaType, string $keyPrefix): array
    {
        $stored = [];
        $prefix = $mediaType === 'video' ? 'video' : 'img';

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: ($mediaType === 'video' ? 'mp4' : 'jpg'));
            $uniqueName = 'uploaded/'.uniqid($prefix.'_').'_'.time().'.'.$ext;
            $filePath = "designs/uploaded/{$uniqueName}";
            $contents = file_get_contents($file->getRealPath());

            $storageResult = $this->s3->storeFile($filePath, $contents, 'public');

            if (! ($storageResult['success'] ?? false)) {
                throw new \RuntimeException('Failed to store media: '.($storageResult['error'] ?? 'unknown'));
            }

            $stored[$keyPrefix.'_'.($index + 1)] = [
                'url' => $storageResult['url'],
                'type' => $mediaType,
            ];
        }

        return $stored;
    }

    /**
     * Resolve a stored path or URL from a legacy string or structured media entry.
     */
    public static function entryUrl(mixed $entry): string
    {
        if (is_array($entry)) {
            return (string) ($entry['url'] ?? '');
        }

        return is_string($entry) ? $entry : '';
    }

    /**
     * @param  array<string, mixed>  $images
     * @return list<string>
     */
    public static function urlsForApi(array $images): array
    {
        $service = new ImageUrlService();
        $urls = [];

        foreach ($images as $entry) {
            $path = self::entryUrl($entry);
            if ($path !== '') {
                $urls[] = $service->getImageUrl($path);
            }
        }

        return $urls;
    }
}
