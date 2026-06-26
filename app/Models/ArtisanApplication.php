<?php

namespace App\Models;

use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanApplication extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const ACTIVE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
    ];

    protected $fillable = [
        'user_id',
        'application_number',
        'status',
        'current_step',
        'form_data',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'form_data' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'current_step' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public static function generateApplicationNumber(): string
    {
        return 'ART' . date('Ymd') . strtoupper(uniqid());
    }

    public function forApi(): array
    {
        $imageUrlService = app(ImageUrlService::class);
        $formData = $this->form_data ?? [];

        if (! empty($formData['portfolio_images']) && is_array($formData['portfolio_images'])) {
            $formData['portfolio_images'] = array_map(function ($entry) use ($imageUrlService) {
                if (! is_array($entry)) {
                    return $entry;
                }

                $path = $entry['path'] ?? '';
                if ($path !== '') {
                    $entry['url'] = $imageUrlService->getImageUrl($path);
                }

                return $entry;
            }, $formData['portfolio_images']);
        }

        return [
            'id' => $this->id,
            'application_number' => $this->application_number,
            'status' => $this->status,
            'current_step' => $this->current_step,
            'form_data' => $formData,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
