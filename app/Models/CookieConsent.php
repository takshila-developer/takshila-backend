<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only log of cookie choices; each change is a new row so the history is provable.
 */
class CookieConsent extends Model
{
    use Prunable;

    // opt_out / opt_in come from the "Opt out of sale/sharing and targeted advertising" switch.
    public const ACTIONS = ['accept_all', 'reject_all', 'custom', 'opt_out', 'opt_in'];

    // Stated in the privacy policy's Cookies section; change both together.
    public const RETENTION_YEARS = 3;

    protected $fillable = [
        'consent_id',
        'user_id',
        'policy_version',
        'analytics',
        'session_replay',
        'advertising',
        'action',
        'user_agent',
    ];

    protected $casts = [
        'policy_version' => 'integer',
        'analytics' => 'boolean',
        'session_replay' => 'boolean',
        'advertising' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYears(self::RETENTION_YEARS));
    }
}
