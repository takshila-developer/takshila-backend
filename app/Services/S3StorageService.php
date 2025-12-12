<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Exception;

class S3StorageService
{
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
            // Store file to S3
            $this->s3Disk->put($path, $content);

            // Set visibility
            if ($visibility === 'public') {
                $this->s3Disk->setVisibility($path, 'public');
            }

            // Get URL
            $url = $this->getS3Url($path);

            return [
                'success' => true,
                'path' => $path,
                'url' => $url,
                'storage_type' => 's3',
                'error' => null
            ];

        } catch (Exception $e) {
            Log::error('S3 storage error: ' . $e->getMessage(), [
                'path' => $path,
                'error' => $e->getMessage()
            ]);

            throw $e;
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
}
