<?php

namespace App\Models;

use App\Services\ProductMediaStorage;
use App\Support\EngageableType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

class Media extends Model
{
    public const COLLECTION_PRODUCT = 'product';

    public const COLLECTION_CONTENT = 'content';

    protected $table = 'media';

    protected $fillable = [
        'mediable_type',
        'mediable_id',
        'collection',
        'sort_order',
        'type',
        'path',
    ];

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  array<string, mixed>  $legacyMap
     */
    public static function importLegacyMap(string $mediableType, int $mediableId, string $collection, array $legacyMap): void
    {
        $morphType = self::resolveMorphAlias($mediableType);

        self::query()
            ->where('mediable_type', $morphType)
            ->where('mediable_id', $mediableId)
            ->where('collection', $collection)
            ->delete();

        $order = 0;
        foreach ($legacyMap as $entry) {
            $path = ProductMediaStorage::entryUrl($entry);
            if ($path === '') {
                continue;
            }

            self::create([
                'mediable_type' => $morphType,
                'mediable_id' => $mediableId,
                'collection' => $collection,
                'sort_order' => $order++,
                'type' => ProductMediaStorage::entryType($entry),
                'path' => $path,
            ]);
        }
    }

    public static function resolveMorphAlias(string $mediableType): string
    {
        $alias = array_search($mediableType, Relation::morphMap(), true);

        if ($alias !== false) {
            return $alias;
        }

        return match ($mediableType) {
            Product::class => EngageableType::PRODUCT,
            Post::class => EngageableType::POST,
            default => $mediableType,
        };
    }
}
