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
        'description',
        'coming_soon',
        'faqs',
    ];

    protected $casts = [
        'coming_soon' => 'boolean',
        'faqs' => 'array',
    ];

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class, 'topic_id');
    }

    public function latestPublishedBlog(): HasOne
    {
        return $this->hasOne(Blog::class, 'topic_id')
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
