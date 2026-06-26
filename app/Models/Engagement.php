<?php

namespace App\Models;

use App\Support\EngageableType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Engagement extends Model
{
    protected $fillable = [
        'user_id',
        'engageable_type',
        'engageable_id',
        'type',
        'comment',
        'rating',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function engageable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeLikes($query)
    {
        return $query->where('type', 'like');
    }

    public function scopeComments($query)
    {
        return $query->where('type', 'comment');
    }

    public function scopeRatings($query)
    {
        return $query->where('type', 'rating');
    }

    public function scopeForEngageableType($query, string $type)
    {
        return $query->where('engageable_type', $type);
    }

    /**
     * @return list<int>
     */
    public static function likedIdsForUser(int $userId, string $engageableType): array
    {
        return self::query()
            ->where('user_id', $userId)
            ->where('type', 'like')
            ->forEngageableType($engageableType)
            ->pluck('engageable_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array<int, float>
     */
    public static function ratingsMapForUser(int $userId, string $engageableType): array
    {
        return self::query()
            ->where('user_id', $userId)
            ->where('type', 'rating')
            ->forEngageableType($engageableType)
            ->pluck('rating', 'engageable_id')
            ->map(fn ($rating) => (float) $rating)
            ->all();
    }
}
