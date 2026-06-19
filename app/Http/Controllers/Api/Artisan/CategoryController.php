<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with(['parent:id,name,slug'])
            ->withCount(['products', 'children'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => array_merge(Category::forApi($category), [
                'parent_name' => $category->parent?->name,
                'sort_order' => $category->sort_order,
                'status' => (bool) $category->status,
                'products_count' => (int) $category->products_count,
                'children_count' => (int) $category->children_count,
            ]));

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
                'parent_options' => Category::parentSelectOptions(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $category = $this->createOrUpdateCategory(new Category(), $request);

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully.',
                'data' => ['category' => Category::forApi($category)],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $category = Category::query()->findOrFail($id);
            $category = $this->createOrUpdateCategory($category, $request);

            return response()->json([
                'success' => true,
                'message' => 'Category updated successfully.',
                'data' => ['category' => Category::forApi($category)],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);

        $childIds = Category::query()->where('parent_id', $category->id)->pluck('id');
        $ids = $childIds->push($category->id);

        Product::query()->whereIn('category_id', $ids)->update(['category_id' => null]);
        Category::query()->whereIn('parent_id', $ids)->update(['parent_id' => null]);
        Category::query()->whereIn('id', $childIds)->delete();
        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully.',
        ]);
    }

    public function parentOptions(Request $request): JsonResponse
    {
        $excludeId = $request->filled('exclude_id') ? (int) $request->input('exclude_id') : null;

        return response()->json([
            'success' => true,
            'data' => [
                'options' => Category::parentSelectOptions($excludeId),
            ],
        ]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $category->status = ! $category->status;
        $category->save();

        return response()->json([
            'success' => true,
            'status' => (bool) $category->status,
        ]);
    }

    private function createOrUpdateCategory(Category $category, Request $request): Category
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $parentId = filled($data['parent_id'] ?? null) ? (int) $data['parent_id'] : null;

        if ($category->exists && $parentId === (int) $category->id) {
            throw ValidationException::withMessages([
                'parent_id' => ['A category cannot be its own parent.'],
            ]);
        }

        if ($category->exists && $parentId !== null) {
            $invalidParents = $category->selfAndDescendantIds();
            if (in_array($parentId, $invalidParents, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Cannot assign a descendant as the parent.'],
                ]);
            }
        }

        $slug = $this->normalizeSlug($data['slug'] ?? '', $data['name']);
        if ($slug === null) {
            throw ValidationException::withMessages([
                'slug' => ['Invalid slug. Use letters, numbers, and underscore only.'],
            ]);
        }

        $slugQuery = Category::query()->where('slug', $slug);
        if ($category->exists) {
            $slugQuery->where('id', '!=', $category->id);
        }
        if ($slugQuery->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['Slug already exists.'],
            ]);
        }

        $oldSlug = $category->exists ? (string) $category->slug : null;

        $category->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'parent_id' => $parentId,
            'sort_order' => $data['sort_order'] ?? 0,
            'status' => $request->boolean('status'),
        ]);

        if ($request->boolean('remove_image')) {
            $category->image = null;
        }

        if ($request->hasFile('image')) {
            $category->storeUploadedImage($request->file('image'));
        }

        $category->save();

        if ($oldSlug && $oldSlug !== $slug) {
            $oldKey = Setting::imagePromptKeyForSlug($oldSlug);
            $newKey = Setting::imagePromptKeyForSlug($slug);
            $existing = Setting::get($oldKey);
            if ($existing !== null && Setting::get($newKey) === null) {
                Setting::set($newKey, $existing, 'text', Setting::GROUP_IMAGE_GENERATION);
                Setting::forget($oldKey);
            }
        }

        return $category->fresh(['parent']);
    }

    private function normalizeSlug(string $slugRaw, string $name): ?string
    {
        $slug = Str::slug(trim($slugRaw) !== '' ? $slugRaw : $name, '_');
        $slug = str_replace('-', '_', $slug);
        $slug = substr($slug, 0, 64);
        if ($slug === '' || ! preg_match('/^[a-z0-9_]+$/', $slug)) {
            return null;
        }

        return $slug;
    }
}
