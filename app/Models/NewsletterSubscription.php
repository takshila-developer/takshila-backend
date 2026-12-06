<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsletterSubscription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'email',
        'unsubscribe_token_hash',
        'welcome_email_sent_at',
        'welcome_email_mailer',
    ];

    protected function casts(): array
    {
        return [
            'welcome_email_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
