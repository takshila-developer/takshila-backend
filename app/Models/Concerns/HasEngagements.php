<?php

namespace App\Models\Concerns;

use App\Models\Engagement;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

trait HasEngagements
{
    public function engagements(): MorphMany
    {
        return $this->morphMany(Engagement::class, 'engageable');
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Engagement::class, 'engageable')->where('type', 'like');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Engagement::class, 'engageable')->where('type', 'comment');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Engagement::class, 'engageable')->where('type', 'rating');
    }

    public function getLikesCount(): int
    {
        if (isset($this->likes_count)) {
            return (int) $this->likes_count;
        }

        return $this->likes()->count();
    }

    public function getCommentsCount(): int
    {
        if (isset($this->comments_count)) {
            return (int) $this->comments_count;
        }

        return $this->comments()->count();
    }

    public function getRatingsCount(): int
    {
        if (isset($this->ratings_count)) {
            return (int) $this->ratings_count;
        }

        return $this->reviews()->count();
    }

    public function getAverageRating(): float
    {
        if (isset($this->average_rating)) {
            return $this->average_rating ? round((float) $this->average_rating, 2) : 0;
        }

        $avgRating = $this->reviews()->whereNotNull('rating')->avg('rating');

        return $avgRating ? round((float) $avgRating, 2) : 0;
    }

    public function isLikedBy(?int $userId = null): bool
    {
        if (! $userId) {
            return false;
        }

        return $this->likes()->where('user_id', $userId)->exists();
    }

    public function isRatedBy(?int $userId = null): bool
    {
        if (! $userId) {
            return false;
        }

        return $this->reviews()->where('user_id', $userId)->exists();
    }

    public function getUserRating(?int $userId = null): ?float
    {
        if (! $userId) {
            return null;
        }

        $engagement = $this->reviews()->where('user_id', $userId)->first();

        return $engagement ? (float) $engagement->rating : null;
    }

    /**
     * @return array{likes_count: int, comments_count: int, average_rating: float}
     */
    public function getEngagementStats(): array
    {
        return [
            'likes_count' => $this->getLikesCount(),
            'comments_count' => $this->getCommentsCount(),
            'average_rating' => $this->getAverageRating(),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    public function scopeWithEngagementStats($query)
    {
        $model = $query->getModel();
        $morphType = $model->getMorphClass();
        $table = $model->getTable();
        $quotedMorphType = DB::getPdo()->quote($morphType);

        return $query->withCount([
            'likes as likes_count',
            'comments as comments_count',
            'reviews as ratings_count',
        ])->addSelect([
            DB::raw("(SELECT AVG(rating) FROM engagements WHERE engagements.engageable_type = {$quotedMorphType} AND engagements.engageable_id = {$table}.id AND engagements.type = 'rating' AND engagements.rating IS NOT NULL) as average_rating"),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function engagementStatsForApi(?int $userId = null): array
    {
        return [
            'likes_count' => $this->getLikesCount(),
            'comments_count' => $this->getCommentsCount(),
            'ratings_count' => $this->getRatingsCount(),
            'average_rating' => $this->getAverageRating(),
            'is_liked' => $userId ? $this->isLikedBy($userId) : false,
            'is_rated' => $userId ? $this->isRatedBy($userId) : false,
            'user_rating' => $userId ? $this->getUserRating($userId) : null,
        ];
    }
}
