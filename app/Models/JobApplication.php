<?php

namespace App\Models;

use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $connection = 'careers';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_SHORTLISTED = 'shortlisted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_HIRED = 'hired';

    public const REVIEWABLE_STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_SHORTLISTED,
    ];

    protected $fillable = [
        'job_posting_id',
        'application_number',
        'status',
        'first_name',
        'last_name',
        'email',
        'phone',
        'mobile',
        'current_location',
        'experience',
        'current_ctc',
        'expected_ctc',
        'notice_period',
        'portfolio_links',
        'resume_path',
        'cover_letter_path',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function applicantName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public static function generateApplicationNumber(): string
    {
        return 'JOB' . date('Ymd') . strtoupper(substr(uniqid(), -6));
    }

    public function forApi(): array
    {
        $imageUrlService = app(ImageUrlService::class);

        return [
            'id' => $this->id,
            'application_number' => $this->application_number,
            'status' => $this->status,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'current_location' => $this->current_location,
            'experience' => $this->experience,
            'current_ctc' => $this->current_ctc,
            'expected_ctc' => $this->expected_ctc,
            'notice_period' => $this->notice_period,
            'portfolio_links' => $this->portfolio_links,
            'resume_url' => $this->resume_path
                ? $imageUrlService->getDocumentUrl($this->resume_path)
                : null,
            'cover_letter_url' => $this->cover_letter_path
                ? $imageUrlService->getDocumentUrl($this->cover_letter_path)
                : null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'job' => $this->relationLoaded('jobPosting') && $this->jobPosting
                ? $this->jobPosting->forApi()
                : null,
        ];
    }
}
