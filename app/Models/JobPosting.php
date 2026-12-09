<?php

namespace App\Models;

use App\Services\ImageUrlService;
use App\Support\Countries;
use App\Support\SafeHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /** @deprecated Use Countries::ALL — kept for any legacy references */
    public const COUNTRIES = Countries::ALL;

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
            'country' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /** Rendered as HTML on the careers page and in the admin portal, so it is sanitised on the way in and out. */
    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => SafeHtml::clean($value),
            set: fn (?string $value) => SafeHtml::clean($value),
        );
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeForCountry($query, string $country)
    {
        $code = strtolower(trim($country));

        return $query->whereJsonContains('country', $code);
    }

    public function employmentTypeLabel(): string
    {
        return self::EMPLOYMENT_TYPES[$this->employment_type] ?? $this->employment_type;
    }

    /**
     * @return array<int, string>
     */
    public function countryCodes(): array
    {
        return Countries::normalize($this->country);
    }

    public function countryLabel(): string
    {
        return implode(', ', Countries::labels($this->countryCodes()));
    }

    public function wfhLabel(): string
    {
        return self::WFH_OPTIONS[$this->wfh] ?? $this->wfh;
    }

    public function forApi(bool $includeDetails = false): array
    {
        $imageUrlService = app(ImageUrlService::class);
        $codes = $this->countryCodes();
        $labels = Countries::labels($codes);

        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'department' => $this->department,
            'department_slug' => \Illuminate\Support\Str::slug($this->department),
            'location' => $this->location,
            'country' => $codes,
            'countries' => $codes,
            'country_labels' => $labels,
            'country_label' => implode(', ', $labels),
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
