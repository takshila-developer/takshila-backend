<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignCandidate extends Model
{
    public const KIND_DIRECTION = 'direction';

    public const KIND_VERSION = 'version';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SELECTED = 'selected';

    public const STATUS_DISCARDED = 'discarded';

    /** Queued: its image is still being made (async directions). */
    public const STATUS_PENDING = 'pending';

    /** Its image could not be made; the round keeps the others. */
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'design_session_id',
        'parent_candidate_id',
        'kind',
        'label',
        'direction_key',
        'prompt_used',
        'image_url',
        'storage_path',
        'status',
        'api_usage_id',
        'generation_meta',
        'sort_order',
    ];

    protected $casts = [
        'generation_meta' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DesignSession::class, 'design_session_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_candidate_id');
    }

    public function apiUsage(): BelongsTo
    {
        return $this->belongsTo(ApiUsage::class);
    }
}
