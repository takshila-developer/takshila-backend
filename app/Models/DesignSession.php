<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DesignSession extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_CHATTING = 'chatting';

    public const STATUS_DIRECTING = 'directing';

    public const STATUS_REFINING = 'refining';

    public const STATUS_SELECTED = 'selected';

    public const STATUS_ABANDONED = 'abandoned';

    protected $fillable = [
        'user_id',
        'status',
        'category_id',
        'category_slug',
        'product_type_slug',
        'title',
        'brief_prompt',
        'piece_type',
        'feeling',
        'selected_candidate_id',
        'product_id',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function selectedCandidate(): BelongsTo
    {
        return $this->belongsTo(DesignCandidate::class, 'selected_candidate_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DesignMessage::class)->orderBy('id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(DesignCandidate::class)->orderBy('sort_order')->orderBy('id');
    }
}
