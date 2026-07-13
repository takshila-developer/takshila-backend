<?php

namespace App\Models;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ApiLog extends Model
{
    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';

    protected $connection = 'logs_pgsql';

    protected $table = 'api_logs';

    public $timestamps = false;

    protected $casts = [
        'trace_id' => 'string',
        'request_id' => 'string',
        'authenticated' => 'boolean',
        'status_code' => 'integer',
        'user_id' => 'integer',
        'processing_time_ms' => 'float',
        'response_time_ms' => 'float',
        'db_query_count' => 'integer',
        'db_query_time_ms' => 'float',
        'cache_hits' => 'integer',
        'cache_misses' => 'integer',
        'queue_jobs' => 'integer',
        'external_api_calls' => 'integer',
        'external_api_time_ms' => 'float',
        'openai_calls' => 'integer',
        'openai_tokens_in' => 'integer',
        'openai_tokens_out' => 'integer',
        'openai_cost' => 'float',
        'requested_at' => 'datetime',
        'responded_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public static function formatTimestamp(DateTimeInterface|CarbonInterface|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::instance($value)
            ->timezone(config('app.timezone'))
            ->format(self::TIMESTAMP_FORMAT);
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return self::formatTimestamp($date) ?? '';
    }
}
