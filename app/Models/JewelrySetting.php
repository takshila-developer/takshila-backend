<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JewelrySetting extends Model
{
    protected $fillable = [
        'category',
        'name',
        'sub_name',
        'value',
        'unit',
    ];

}
