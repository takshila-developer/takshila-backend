<?php

namespace App\Models;

use App\Models\Concerns\HasEngagements;
use App\Models\Concerns\HasMediableMedia;
use App\Services\ProductMediaStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasEngagements, HasMediableMedia, SoftDeletes;

    public const SOURCE_STANDALONE = 'standalone';

    public const SOURCE_PRODUCT = 'product';

    protected $fillable = [
        'user_id',
        'product_id',
        'category_id',
        'source',
        'title',
        'caption',
        'content_type',
        'is_published',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeForFeed($query)
    {
        return $query
            ->where('is_published', true)
            ->where('is_active', true);
    }

    /**
     * @param  array{content_type?: ?string, content_media?: array<string, mixed>}|null  $feedContent
     */
    public static function unpublishForProduct(Product $product): void
    {
        self::query()
            ->where('product_id', $product->id)
            ->update(['is_published' => false]);
    }

    public static function syncFromProduct(Product $product, ?array $feedContent = null): ?self
    {
        if (! $product->user_id) {
            return null;
        }

        if (! $product->is_community_uploaded || ! $product->is_active) {
            self::unpublishForProduct($product);

            return null;
        }

        $meta = is_string($product->meta_data)
            ? (json_decode($product->meta_data, true) ?? [])
            : (is_array($product->meta_data) ? $product->meta_data : []);
        $description = (string) ($meta['description'] ?? $product->details ?? '');

        $existing = self::query()->where('product_id', $product->id)->first();
        $contentType = $existing?->content_type;
        $contentMedia = null;
        $caption = $description !== '' ? $description : null;

        if ($feedContent !== null) {
            if (array_key_exists('caption', $feedContent)) {
                $caption = filled($feedContent['caption'] ?? null)
                    ? (string) $feedContent['caption']
                    : null;
            }
            if (array_key_exists('content_type', $feedContent)) {
                $contentType = $feedContent['content_type'];
            }
            if (array_key_exists('content_media', $feedContent)) {
                $contentMedia = is_array($feedContent['content_media']) ? $feedContent['content_media'] : [];
            }
        }

        $post = self::updateOrCreate(
            ['product_id' => $product->id],
            [
                'user_id' => $product->user_id,
                'category_id' => $product->category_id,
                'source' => self::SOURCE_PRODUCT,
                'title' => $product->name,
                'caption' => $caption,
                'content_type' => $contentType,
                'is_published' => true,
                'is_active' => true,
            ]
        );

        if ($contentMedia !== null) {
            $post->syncMediaCollection(Media::COLLECTION_CONTENT, $contentMedia);
        }

        return $post;
    }

    /**
     * @return array<string, mixed>
     */
    public function toFeedPayload(): array
    {
        $this->loadMissing('mediaItems');
        $raw = $this->getLegacyMediaMap(Media::COLLECTION_CONTENT);
        $entries = ProductMediaStorage::entriesForApi($raw);

        return [
            'id' => $this->id,
            'source' => $this->source,
            'product_id' => $this->product_id,
            'user_id' => $this->user_id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'caption' => $this->caption,
            'content_type' => $this->content_type,
            'content_media' => array_column($entries, 'url'),
            'content_media_entries' => $entries,
            'likes_count' => $this->getLikesCount(),
            'comments_count' => $this->getCommentsCount(),
            'ratings_count' => $this->getRatingsCount(),
            'average_rating' => $this->getAverageRating(),
            'is_published' => $this->is_published,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
