<?php

namespace App\Models;

use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'sort_order',
        'status',
        'image_prompt_template',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function isJewelleryLeaf(): bool
    {
        $this->loadMissing('parent');

        return $this->parent_id !== null
            && $this->parent?->slug === 'jewellery';
    }

    public function isCatalogLeaf(): bool
    {
        return $this->parent_id !== null;
    }

    public function imageUrl(): ?string
    {
        if (empty($this->image)) {
            return null;
        }

        return app(ImageUrlService::class)->getImageUrl((string) $this->image);
    }

    public function storeUploadedImage(UploadedFile $file): void
    {
        $s3Service = new S3StorageService();
        $fileName = 'categories/category_'.uniqid().'.'.$file->getClientOriginalExtension();
        $storageResult = $s3Service->storeFile($fileName, file_get_contents($file->getRealPath()), 'public');

        if (! $storageResult['success']) {
            throw ValidationException::withMessages([
                'image' => ['Failed to upload image: '.($storageResult['error'] ?? 'Unknown error')],
            ]);
        }

        $this->image = $storageResult['path'];
    }

    /**
     * @return Collection<int, Category>
     */
    public static function rootCategories(): Collection
    {
        return static::query()
            ->active()
            ->roots()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public static function subtypesForParent(int $parentId): Collection
    {
        return static::query()
            ->active()
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Resolve the product's category from API / generation payload.
     * Prefers leaf / product type (product_type_*) over parent category_* when both are sent.
     */
    public static function resolveFromPayload(array $data, bool $defaultToRing = true): ?self
    {
        if (! empty($data['product_type_id'])) {
            $category = static::query()
                ->active()
                ->whereKey((int) $data['product_type_id'])
                ->first();
            if ($category) {
                return $category;
            }
        }

        if (! empty($data['product_type_slug'])) {
            $category = static::query()
                ->active()
                ->where('slug', (string) $data['product_type_slug'])
                ->first();
            if ($category) {
                return $category;
            }
        }

        if (! empty($data['category_id'])) {
            $category = static::query()
                ->active()
                ->whereKey((int) $data['category_id'])
                ->first();
            if ($category) {
                return $category;
            }
        }

        if (! empty($data['category_slug'])) {
            $category = static::query()
                ->active()
                ->where('slug', (string) $data['category_slug'])
                ->first();
            if ($category) {
                return $category;
            }
        }

        if ($defaultToRing) {
            return static::query()->active()->where('slug', 'ring')->first();
        }

        return null;
    }

    public static function resolveIdFromRequest(Request $request, bool $defaultToRing = true): ?int
    {
        $category = static::resolveFromPayload($request->all(), $defaultToRing);

        return $category?->id;
    }

    public static function jewelleryRootId(): ?int
    {
        static $id = null;
        if ($id === null) {
            $id = static::query()->where('slug', 'jewellery')->value('id');
            $id = $id ? (int) $id : null;
        }

        return $id;
    }

    public static function defaultRingId(): ?int
    {
        static $id = null;
        if ($id === null) {
            $id = static::query()->active()->where('slug', 'ring')->value('id');
            $id = $id ? (int) $id : null;
        }

        return $id;
    }

    /**
     * Leaf categories under jewellery (former product types).
     *
     * @return Collection<int, Category>
     */
    public static function jewelleryTypeOptions(): Collection
    {
        $rootId = static::jewelleryRootId();
        if (! $rootId) {
            return collect();
        }

        return static::query()
            ->active()
            ->where('parent_id', $rootId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function treeForApi(bool $activeOnly = true): array
    {
        $query = static::query()->orderBy('sort_order')->orderBy('name');
        if ($activeOnly) {
            $query->active();
        }

        $all = $query->get();
        $byParent = $all->groupBy(fn (Category $c) => $c->parent_id ?? 0);

        $build = function (?int $parentId) use (&$build, $byParent): array {
            $key = $parentId ?? 0;
            $nodes = $byParent->get($key, collect());

            return $nodes->map(function (Category $category) use ($build) {
                return array_merge(static::forApi($category), [
                    'children' => $build((int) $category->id),
                ]);
            })->values()->all();
        };

        return $build(null);
    }

    /**
     * @return array{id: int, slug: string, name: string, parent_id: int|null, image_url: string|null}
     */
    public static function forApi(?self $category): ?array
    {
        if (! $category) {
            return null;
        }

        $category->loadMissing('parent');

        return [
            'id' => (int) $category->id,
            'slug' => (string) $category->slug,
            'name' => (string) $category->name,
            'parent_id' => $category->parent_id ? (int) $category->parent_id : null,
            'parent_slug' => $category->parent?->slug,
            'image_url' => $category->imageUrl(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rootsForApi(): array
    {
        return static::rootCategories()
            ->map(fn (self $c) => static::forApi($c))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function subtypesForApi(int $parentId): array
    {
        return static::subtypesForParent($parentId)
            ->map(fn (self $c) => static::forApi($c))
            ->values()
            ->all();
    }

    /**
     * IDs of this category and all descendants (for parent-picker exclusions).
     *
     * @return list<int>
     */
    public function selfAndDescendantIds(): array
    {
        $ids = [(int) $this->id];
        $queue = [(int) $this->id];

        while ($queue !== []) {
            $parentId = array_shift($queue);
            $childIds = static::query()->where('parent_id', $parentId)->pluck('id')->all();
            foreach ($childIds as $childId) {
                $childId = (int) $childId;
                if (! in_array($childId, $ids, true)) {
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $ids;
    }

    /**
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    public static function expandIdsWithDescendants(array $categoryIds): array
    {
        $expanded = [];

        foreach ($categoryIds as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0) {
                continue;
            }

            $category = static::query()->active()->find($id);
            if (! $category) {
                continue;
            }

            foreach ($category->selfAndDescendantIds() as $descendantId) {
                $expanded[(int) $descendantId] = true;
            }
        }

        return array_keys($expanded);
    }

    /**
     * Flat options for parent &lt;select&gt; with tree indentation.
     *
     * @return list<array{id: int|string, label: string}>
     */
    public static function parentSelectOptions(?int $excludeCategoryId = null): array
    {
        $excludeIds = [];
        if ($excludeCategoryId) {
            $category = static::query()->find($excludeCategoryId);
            if ($category) {
                $excludeIds = $category->selfAndDescendantIds();
            }
        }

        $all = static::query()->orderBy('sort_order')->orderBy('name')->get();
        $options = [['id' => '', 'label' => '— Root —']];

        $append = function (?int $parentId, int $depth) use (&$append, $all, $excludeIds, &$options): void {
            foreach ($all->where('parent_id', $parentId) as $category) {
                if (in_array((int) $category->id, $excludeIds, true)) {
                    continue;
                }
                $options[] = [
                    'id' => (int) $category->id,
                    'label' => str_repeat('— ', $depth).$category->name,
                ];
                $append((int) $category->id, $depth + 1);
            }
        };

        $append(null, 0);

        return $options;
    }
}
