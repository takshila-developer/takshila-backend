<?php

namespace App\Models;

use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    protected $connection = 'careers';

    public const DEPARTMENTS = [
        'Operations',
        'Design',
        'Engineering',
        'Marketing',
        'Others',
    ];

    public const COUNTRIES = [
        'us' => 'United States',
        'india' => 'India',
        'uk' => 'United Kingdom',
    ];

    public const WFH_OPTIONS = [
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'office' => 'Office',
    ];

    public const EMPLOYMENT_TYPES = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'internship' => 'Internship',
        'student_programs' => 'Student Programs',
    ];

    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'country',
        'wfh',
        'employment_type',
        'description',
        'hero_image',
        'is_published',
        'published_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function employmentTypeLabel(): string
    {
        return self::EMPLOYMENT_TYPES[$this->employment_type] ?? $this->employment_type;
    }

    public function countryLabel(): string
    {
        return self::COUNTRIES[$this->country] ?? $this->country;
    }

    public function wfhLabel(): string
    {
        return self::WFH_OPTIONS[$this->wfh] ?? $this->wfh;
    }

    public function forApi(bool $includeDetails = false): array
    {
        $imageUrlService = app(ImageUrlService::class);

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'department' => $this->department,
            'department_slug' => \Illuminate\Support\Str::slug($this->department),
            'location' => $this->location,
            'country' => $this->country,
            'country_label' => $this->countryLabel(),
            'wfh' => $this->wfh,
            'wfh_label' => $this->wfhLabel(),
            'employment_type' => $this->employment_type,
            'employment_type_label' => $this->employmentTypeLabel(),
            'hero_image' => $this->hero_image
                ? $imageUrlService->getImageUrl($this->hero_image)
                : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'sort_order' => $this->sort_order,
        ];

        if ($includeDetails) {
            $data['description'] = $this->description;
        }

        return $data;
    }
}
