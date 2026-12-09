<?php

namespace App\Models;

use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $fillable = [
        'topic_id',
        'title',
        'author_name',
        'meta_title',
        'meta_description',
        'canonical_url',
        'slug',
        'content',
        'sections',
        'left_cta_section',
        'sources',
        'citation_text',
        'author_about',
        'author_image',
        'thumbnail',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'sections' => 'array',
        'left_cta_section' => 'array',
        'sources' => 'array',
    ];

    /** Rendered as HTML on the storefront, so it is sanitised on the way in and on the way out. */
    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => SafeHtml::clean($value),
            set: fn (?string $value) => SafeHtml::clean($value),
        );
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(BlogTopic::class);
    }
}
