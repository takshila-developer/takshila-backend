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

    /** Alphabet for public session codes (letters + digits, length 8). */
    private const PUBLIC_ID_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'user_id',
        'public_id',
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

    protected static function booted(): void
    {
        static::creating(function (DesignSession $session) {
            if (! empty($session->public_id)) {
                return;
            }
            $session->public_id = static::generatePublicId();
        });
    }

    /**
     * Unique 8-character code (letters + numbers) for URLs / API.
     */
    public static function generatePublicId(): string
    {
        $alphabet = self::PUBLIC_ID_ALPHABET;
        $max = strlen($alphabet) - 1;

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
        } while (static::query()->where('public_id', $code)->exists());

        return $code;
    }

    /**
     * Resolve a session for the owner by public code or legacy numeric id.
     */
    public static function findOwnedForUser(string|int $key, int $userId): ?self
    {
        $key = trim((string) $key);
        if ($key === '') {
            return null;
        }

        $query = static::query()->where('user_id', $userId);

        if (preg_match('/^[A-Za-z0-9]{8}$/', $key)) {
            return (clone $query)->where('public_id', strtoupper($key))->first()
                ?? (clone $query)->where('public_id', $key)->first();
        }

        if (ctype_digit($key)) {
            return $query->whereKey((int) $key)->first();
        }

        return null;
    }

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
