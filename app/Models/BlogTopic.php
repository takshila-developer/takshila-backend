<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BlogTopic extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'cover_image',
        'faqs',
    ];

    protected $casts = [
        'faqs' => 'array',
    ];

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class, 'topic_id');
    }

    public function latestPublishedBlog(): HasOne
    {
        return $this->hasOne(Blog::class, 'topic_id')
            ->ofMany(
                ['published_at' => 'max', 'id' => 'max'],
                fn ($query) => $query->where('is_published', true),
            );
    }
}
