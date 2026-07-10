<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $connection = 'logs_pgsql';

    protected $table = 'api_logs';

    public $timestamps = false;

    protected $casts = [
        'authenticated' => 'boolean',
        'status_code' => 'integer',
        'processing_time_ms' => 'float',
        'user_id' => 'integer',
        'payload' => 'array',
        'request_time' => 'datetime',
        'response_time' => 'datetime',
        'created_at' => 'datetime',
    ];
}
