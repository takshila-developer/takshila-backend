<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $fillable = [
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
}
