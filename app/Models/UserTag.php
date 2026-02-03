<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTag extends Model
{
    protected $fillable = [
        'user_id',
        'tag_id',
        'weight',
        'last_interaction_at',
    ];

    protected $casts = [
        'last_interaction_at' => 'datetime',
    ];

    /**
     * Get the user that owns the user tag.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the tag associated with the user tag.
     */
    public function tag()
    {
        return $this->belongsTo(Tag::class);
    }
}
