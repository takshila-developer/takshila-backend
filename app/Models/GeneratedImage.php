<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneratedImage extends Model
{
    protected $fillable = [
        'user_id',
        'images',
        'meta_data',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
