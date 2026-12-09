<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class CmsSection extends Model
{
    /** Default page slug for the marketing homepage. Add more as new pages adopt the CMS. */
    public const PAGE_NEW_HOME = 'new-home';

    public const SECTION_ENGAGEMENT_RINGS_BANNER = 'engagement_rings_banner';

    public const SECTION_CHRISTMAS_LOOKBOOK = 'christmas_lookbook';

    protected $fillable = [
        'page',
        'section_key',
        'data',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public static function cacheKeyForPage(string $page): string
    {
        return "cms.page.{$page}";
    }

    public function scopeForPage(Builder $query, string $page): Builder
    {
        return $query->where('page', $page);
    }

    /** Active, and within its optional scheduling window (if any). */
    public function scopeVisible(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * Public, cached payload for a page: `section_key => data` for every currently-visible section.
     *
     * @return array<string, mixed>
     */
    public static function renderedForPage(string $page): array
    {
        return Cache::remember(self::cacheKeyForPage($page), 300, function () use ($page) {
            return static::query()
                ->forPage($page)
                ->visible()
                ->orderBy('id')
                ->get()
                ->mapWithKeys(fn (self $section) => [$section->section_key => $section->data])
                ->all();
        });
    }

    public static function forgetPageCache(string $page): void
    {
        Cache::forget(self::cacheKeyForPage($page));
    }

    /**
     * Normalize older hero payloads to the single public hero_media field.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeHeroMedia(array $data): array
    {
        if (array_key_exists('hero_media', $data)) {
            $media = $data['hero_media'];
        } else {
            $media = ($data['heroVideo'] ?? '')
                ?: (($data['heroImage'] ?? '') ?: ($data['image'] ?? ''));
        }

        unset($data['heroImage'], $data['heroVideo'], $data['image']);
        $data['hero_media'] = is_string($media) ? $media : '';

        return $data;
    }
}
