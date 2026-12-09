<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Exception;

class S3StorageService
{
    /** Types served inline. Anything else (HTML, SVG, scripts, unknown) is stored as an attachment so it never renders as a page. */
    private const INLINE_TYPES_BY_EXTENSION = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'mp4' => 'video/mp4',
        'm4v' => 'video/x-m4v',
        'mov' => 'video/quicktime',
        'webm' => 'video/webm',
        'avi' => 'video/x-msvideo',
        'mkv' => 'video/x-matroska',
        'pdf' => 'application/pdf',
        'glb' => 'model/gltf-binary',
        'stl' => 'model/stl',
    ];

    private $s3Disk;
    private $publicDisk;
    private $useS3;

    public function __construct()
    {
        $this->s3Disk = Storage::disk('s3');
        $this->publicDisk = Storage::disk('public');
        $this->useS3 = $this->isS3Configured();
    }

    /**
     * Check if S3 is properly configured
     */
    private function isS3Configured(): bool
    {
        try {
            $awsKey = config('filesystems.disks.s3.key');
            $awsSecret = config('filesystems.disks.s3.secret');
            $awsRegion = config('filesystems.disks.s3.region');
            $awsBucket = config('filesystems.disks.s3.bucket');

            return !empty($awsKey) && !empty($awsSecret) && !empty($awsRegion) && !empty($awsBucket);
        } catch (Exception $e) {
            Log::warning('S3 configuration check failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Store file to S3 only (no local fallback). Used for resumes/cover letters.
     */
    public function storeFileToS3(string $path, $content, string $visibility = 'public'): array
    {
        $result = [
            'success' => false,
            'path' => null,
            'url' => null,
            'storage_type' => null,
            'error' => null,
        ];

        if (! $this->useS3) {
            $result['error'] = 'AWS S3 is not configured';

            return $result;
        }

        try {
            return $this->storeToS3($path, $content, $visibility);
        } catch (Exception $e) {
            Log::error('S3-only storage failed: ' . $e->getMessage());
            $result['error'] = $e->getMessage();

            return $result;
        }
    }

    /**
     * Store file with S3 fallback to local storage
     */
    public function storeFile(string $path, $content, string $visibility = 'public'): array
    {
        $result = [
            'success' => false,
            'path' => null,
            'url' => null,
            'storage_type' => null,
            'error' => null
        ];

        // Try S3 first if configured
        if ($this->useS3) {
            try {
                $result = $this->storeToS3($path, $content, $visibility);
                if ($result['success']) {
                    return $result;
                }
            } catch (Exception $e) {
                Log::error('S3 storage failed, falling back to local: ' . $e->getMessage());
                $result['error'] = $e->getMessage();
            }
        }

        // Fallback to local storage
        try {
            $result = $this->storeToLocal($path, $content, $visibility);
        } catch (Exception $e) {
            Log::error('Local storage also failed: ' . $e->getMessage());
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Store file to S3
     */
    private function storeToS3(string $path, $content, string $visibility = 'public'): array
    {
        try {
            // Put WITHOUT ACL options first. Buckets with "Bucket owner enforced"
            // reject PutObjectAcl / visibility and can fail the whole write.
            $stored = $this->s3Disk->put($path, $content, self::uploadOptions($path, $content));

            if (! $stored || ! $this->s3Disk->exists($path)) {
                throw new Exception('S3 put failed or object missing after write: ' . $path);
            }

            try {
                if ($visibility === 'public') {
                    $this->s3Disk->setVisibility($path, 'public');
                }
            } catch (Exception $visibilityError) {
                Log::warning('S3 setVisibility skipped (bucket may block ACLs)', [
                    'path' => $path,
                    'error' => $visibilityError->getMessage(),
                ]);
            }

            return [
                'success' => true,
                'path' => $path,
                'url' => $this->getS3Url($path),
                'storage_type' => 's3',
                'error' => null,
            ];
        } catch (Exception $e) {
            Log::error('S3 storage error: ' . $e->getMessage(), [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * S3 put options with an explicit Content-Type: from the extension when it is a known media type,
     * otherwise from the bytes when those are a known media type, otherwise a download.
     *
     * @return array<string, string>
     */
    public static function uploadOptions(string $path, $content): array
    {
        $type = self::INLINE_TYPES_BY_EXTENSION[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if ($type === null && is_string($content) && $content !== '') {
            $sniffed = (new \finfo(FILEINFO_MIME_TYPE))->buffer(substr($content, 0, 4096)) ?: '';
            $type = in_array($sniffed, self::INLINE_TYPES_BY_EXTENSION, true) ? $sniffed : null;
        }

        return $type !== null
            ? ['ContentType' => $type]
            : ['ContentType' => 'application/octet-stream', 'ContentDisposition' => 'attachment'];
    }

    /**
     * Whether an object exists on the S3 disk.
     */
    public function objectExists(string $path): bool
    {
        try {
            if (! $this->useS3) {
                return false;
            }

            $path = ltrim(str_replace('\\', '/', $path), '/');
            if (str_starts_with($path, 'storage/')) {
                $path = substr($path, strlen('storage/'));
            }

            return $this->s3Disk->exists($path);
        } catch (Exception $e) {
            Log::warning('S3 exists() check failed', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Temporary signed URL for private S3 objects (e.g. resumes).
     */
    public function getTemporaryUrl(string $path, int $minutes = 60): ?string
    {
        try {
            if (! $this->useS3) {
                return null;
            }

            $path = ltrim(str_replace('\\', '/', $path), '/');
            if (str_starts_with($path, 'storage/')) {
                $path = substr($path, strlen('storage/'));
            }

            return $this->s3Disk->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (Exception $e) {
            Log::warning('Failed to create S3 temporary URL, falling back to public URL', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return $this->getS3Url($path);
        }
    }

    /**
     * Store file to local storage
     */
    private function storeToLocal(string $path, $content, string $visibility = 'public'): array
    {
        try {
            // Store file locally
            $this->publicDisk->put($path, $content);

            // Get full URL with base path - use ASSET_URL if available, otherwise use APP_URL
            $baseUrl = env('ASSET_URL') ?: config('app.url');
            $url = rtrim($baseUrl, '/') . '/storage/' . $path;

            return [
                'success' => true,
                'path' => 'storage/' . $path,
                'url' => $url,
                'storage_type' => 'local',
                'error' => null
            ];

        } catch (Exception $e) {
            Log::error('Local storage error: ' . $e->getMessage(), [
                'path' => $path,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Store multiple files
     */
    public function storeMultipleFiles(array $files, string $basePath = '', string $visibility = 'public'): array
    {
        $results = [];

        foreach ($files as $index => $file) {
            $fileName = $this->generateUniqueFileName($file, $index);
            $fullPath = $basePath ? $basePath . '/' . $fileName : $fileName;

            $result = $this->storeFile($fullPath, $file, $visibility);
            $results["image_" . ($index + 1)] = $result;
        }

        return $results;
    }

    /**
     * Generate unique filename
     */
    private function generateUniqueFileName($file, int $index = 0): string
    {
        if (is_string($file)) {
            // For content strings, use timestamp
            return 'file_' . uniqid() . '_' . time() . '.png';
        }

        if (is_object($file) && method_exists($file, 'getClientOriginalExtension')) {
            // For uploaded files
            return 'uploaded_' . uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
        }

        // Fallback
        return 'file_' . uniqid() . '_' . time() . '.png';
    }

    /**
     * Delete file from storage
     */
    public function deleteFile(string $path, string $storageType = null): bool
    {
        try {
            if ($storageType === 's3' || ($storageType === null && $this->useS3)) {
                return $this->s3Disk->delete($path);
            } else {
                return $this->publicDisk->delete($path);
            }
        } catch (Exception $e) {
            Log::error('File deletion failed: ' . $e->getMessage(), [
                'path' => $path,
                'storage_type' => $storageType
            ]);
            return false;
        }
    }

    /**
     * Get file URL
     */
    public function getFileUrl(string $path, string $storageType = null): string
    {
        try {
            if ($storageType === 's3' || ($storageType === null && $this->useS3)) {
                return $this->getS3Url($path);
            } else {
                // Get full URL with base path - use ASSET_URL if available, otherwise use APP_URL
                $baseUrl = env('ASSET_URL') ?: config('app.url');
                return rtrim($baseUrl, '/') . '/storage/' . $path;
            }
        } catch (Exception $e) {
            Log::error('Failed to get file URL: ' . $e->getMessage(), [
                'path' => $path,
                'storage_type' => $storageType
            ]);
            $baseUrl = env('ASSET_URL') ?: config('app.url');
            return rtrim($baseUrl, '/') . '/storage/default-image.jpg'; // Fallback image
        }
    }

    /**
     * Check if S3 is available
     */
    public function isS3Available(): bool
    {
        return $this->useS3;
    }

    /**
     * Get storage status
     */
    public function getStorageStatus(): array
    {
        return [
            's3_configured' => $this->isS3Configured(),
            's3_available' => $this->useS3,
            'fallback_enabled' => true
        ];
    }

    /**
     * Get S3 URL for a file
     */
    private function getS3Url(string $path): string
    {
        try {
            $cdnUrl = $this->bunnyCdnUrl();
            if ($cdnUrl !== null) {
                return $cdnUrl . '/' . ltrim($path, '/');
            }

            // Construct URL manually to avoid method_exists issues
            $region = config('filesystems.disks.s3.region');
            $bucket = config('filesystems.disks.s3.bucket');
            $endpoint = config('filesystems.disks.s3.endpoint');

            if ($endpoint) {
                // Custom endpoint (like DigitalOcean Spaces, MinIO, etc.)
                return rtrim($endpoint, '/') . '/' . $bucket . '/' . $path;
            } else {
                // Standard AWS S3 URL
                return "https://{$bucket}.s3.{$region}.amazonaws.com/{$path}";
            }
        } catch (Exception $e) {
            Log::error('Failed to generate S3 URL: ' . $e->getMessage(), [
                'path' => $path
            ]);

            // Ultimate fallback
            $bucket = config('filesystems.disks.s3.bucket');
            $region = config('filesystems.disks.s3.region');
            return "https://{$bucket}.s3.{$region}.amazonaws.com/{$path}";
        }
    }

    /**
     * Bunny CDN Pull Zone base URL when configured (e.g. https://takshila.b-cdn.net), else null.
     */
    private function bunnyCdnUrl(): ?string
    {
        if (! config('cdn.bunny.enabled')) {
            return null;
        }

        $url = config('cdn.bunny.url');

        return $url ? rtrim($url, '/') : null;
    }
}
