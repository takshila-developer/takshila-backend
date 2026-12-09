<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiUsage extends Model
{
    protected $table = 'api_usages';

    protected $casts = [
        'success' => 'boolean',
        'request_json' => 'array',
        'response_json' => 'array',
        'cost_usd' => 'decimal:6',
    ];

    protected $fillable = [
        'user_id',
        'ai_model_id',
        'account_id',
        'product_id',
        'design_session_id',
        'kind',
        'endpoint',
        'provider_code',
        'model_name',
        'success',
        'status_code',
        'latency_ms',
        'error_message',
        'request_json',
        'response_json',
        'prompt_length',
        'images_count',
        'input_tokens',
        'output_tokens',
        'total_tokens',
        'cost_usd',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

