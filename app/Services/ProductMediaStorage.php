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
     * Store uploads with per-file type detection (image or video).
     *
     * @param  list<UploadedFile>  $files
     * @return array<string, array{url: string, type: string}>
     */
    public function storeManyAuto(array $files, string $keyPrefix = 'media'): array
    {
        $stored = [];

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $type = self::detectType($file);
            $prefix = $type === 'video' ? 'video' : 'img';
            $ext = strtolower($file->getClientOriginalExtension() ?: ($type === 'video' ? 'mp4' : 'jpg'));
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

            $stored[$keyPrefix.'_'.($index + 1)] = [
                'url' => $storageResult['url'],
                'type' => $type,
            ];
        }

        return $stored;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return array<string, array{url: string, type: string}|string>
     */
    public function storeMany(array $files, string $mediaType): array
    {
        if ($mediaType === 'auto') {
            return $this->storeManyAuto($files);
        }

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
    public function storeManyWithPrefix(array $files, ?string $mediaType, string $keyPrefix): array
    {
        if ($mediaType === null || $mediaType === '' || $mediaType === 'auto') {
            return $this->storeManyAuto($files, $keyPrefix);
        }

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

    public static function guessMediaTypeFromPath(string $path): string
    {
        $pathOnly = parse_url($path, PHP_URL_PATH) ?? $path;
        $ext = strtolower(pathinfo($pathOnly, PATHINFO_EXTENSION));

        return in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'quicktime'], true) ? 'video' : 'image';
    }

    public static function detectType(UploadedFile $file): string
    {
        $mime = (string) $file->getMimeType();

        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if (in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'quicktime'], true)) {
            return 'video';
        }

        return 'image';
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

    public static function entryType(mixed $entry): string
    {
        if (is_array($entry)) {
            return (string) ($entry['type'] ?? 'image');
        }

        if (is_string($entry) && $entry !== '') {
            return self::guessMediaTypeFromPath($entry);
        }

        return 'image';
    }

    /**
     * @param  array<string, mixed>  $media
     * @return list<string>
     */
    public static function urlsForApi(array $media): array
    {
        return array_values(array_map(
            fn (array $entry) => $entry['url'],
            self::entriesForApi($media)
        ));
    }

    /**
     * @param  array<string, mixed>  $media
     * @return list<array{url: string, type: string}>
     */
    public static function entriesForApi(array $media): array
    {
        $service = new ImageUrlService();
        $entries = [];

        foreach ($media as $entry) {
            $path = self::entryUrl($entry);
            if ($path === '') {
                continue;
            }

            $entries[] = [
                'url' => $service->getImageUrl($path),
                'type' => self::entryType($entry),
            ];
        }

        return $entries;
    }
}
