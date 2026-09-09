<?php

namespace App\Models\Concerns;

use App\Models\Media;
use App\Services\ProductMediaStorage;
use App\Services\S3StorageService;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

trait HasMediableMedia
{
    public function mediaItems(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->orderBy('sort_order');
    }

    /**
     * Legacy map shape for backward-compatible APIs (media_1 => {url, type}).
     *
     * @return array<string, array{url: string, type: string}|string>
     */
    public function getLegacyMediaMap(string $collection = Media::COLLECTION_PRODUCT): array
    {
        $items = $this->relationLoaded('mediaItems')
            ? $this->mediaItems->where('collection', $collection)->values()
            : $this->mediaItems()->where('collection', $collection)->orderBy('sort_order')->get();

        $map = [];
        foreach ($items as $index => $item) {
            $map['media_'.($index + 1)] = [
                'url' => $item->path,
                'type' => $item->type,
            ];
        }

        return $map;
    }

    /**
     * @return array<string, array{url: string, type: string}|string>
     */
    public function getMedia(): array
    {
        return $this->getLegacyMediaMap(Media::COLLECTION_PRODUCT);
    }

    /**
     * @param  array<string, mixed>  $entries
     */
    public function syncMediaCollection(string $collection, array $entries, bool $replace = true): void
    {
        if ($replace) {
            $this->mediaItems()->where('collection', $collection)->delete();
        }

        $order = $replace
            ? 0
            : (int) ($this->mediaItems()->where('collection', $collection)->max('sort_order') ?? -1) + 1;

        foreach ($entries as $entry) {
            $path = ProductMediaStorage::entryUrl($entry);
            if ($path === '') {
                continue;
            }

            $this->mediaItems()->create([
                'collection' => $collection,
                'sort_order' => $order++,
                'type' => ProductMediaStorage::entryType($entry),
                'path' => $path,
            ]);
        }
    }

    public function clearMediaCollection(string $collection): void
    {
        $this->mediaItems()->where('collection', $collection)->delete();
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function appendUploadedMedia(string $collection, array $files, bool $replaceAll = false): void
    {
        if ($replaceAll) {
            $this->clearMediaCollection($collection);
        }

        if ($files === []) {
            return;
        }

        $stored = (new ProductMediaStorage)->storeManyAuto($files, $collection === Media::COLLECTION_CONTENT ? 'content' : 'media');
        $this->syncMediaCollection($collection, $stored, replace: $replaceAll);
    }

    /**
     * @param  list<int>  $ids
     */
    public function deleteMediaByIds(string $collection, array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return;
        }

        $s3 = new S3StorageService();

        foreach ($this->mediaItems()->where('collection', $collection)->whereIn('id', $ids)->get() as $item) {
            $this->deleteStoredMediaFile($s3, $item->path);
            $item->delete();
        }
    }

    /**
     * @param  list<string>  $fileNames
     */
    public function deleteMediaByFileNames(string $collection, array $fileNames): void
    {
        if ($fileNames === []) {
            return;
        }

        $s3 = new S3StorageService();

        foreach ($this->mediaItems()->where('collection', $collection)->get() as $item) {
            foreach ($fileNames as $fileName) {
                if (! str_contains($item->path, $fileName)) {
                    continue;
                }

                $this->deleteStoredMediaFile($s3, $item->path);
                $item->delete();
                break;
            }
        }
    }

    private function deleteStoredMediaFile(S3StorageService $s3, string $path): void
    {
        try {
            $storageType = str_starts_with($path, 'http')
                && (str_contains($path, '.s3.')
                    || str_contains($path, 'amazonaws.com')
                    || str_contains($path, 'digitaloceanspaces.com'))
                ? 's3'
                : null;
            $s3->deleteFile($this->storagePathFromUrl($path), $storageType);
        } catch (\Exception $e) {
            Log::warning('Failed to delete media file', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Permanently remove every media item in a collection from S3/local storage and the media table.
     */
    public function deleteAllMedia(string $collection): void
    {
        $s3 = new S3StorageService();

        foreach ($this->mediaItems()->where('collection', $collection)->get() as $item) {
            try {
                $storageType = str_starts_with($item->path, 'http')
                    && (str_contains($item->path, '.s3.')
                        || str_contains($item->path, 'amazonaws.com')
                        || str_contains($item->path, 'digitaloceanspaces.com'))
                    ? 's3'
                    : null;
                $s3->deleteFile($this->storagePathFromUrl($item->path), $storageType);
            } catch (\Exception $e) {
                Log::warning('Failed to delete media file', [
                    'path' => $item->path,
                    'error' => $e->getMessage(),
                ]);
            }

            $item->delete();
        }
    }

    private function storagePathFromUrl(string $value): string
    {
        if (preg_match('/^(designs\/|uploads\/|storage\/|orders\/|blogs\/)/', $value)) {
            return str_replace('storage/', '', $value);
        }

        if (str_starts_with($value, 'http')) {
            $parsedUrl = parse_url($value);
            if (isset($parsedUrl['path'])) {
                $path = ltrim($parsedUrl['path'], '/');
                $pathParts = explode('/', $path, 2);

                return count($pathParts) > 1 ? $pathParts[1] : $path;
            }
        }

        return $value;
    }
}
