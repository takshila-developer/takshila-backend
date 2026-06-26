<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $categories = Category::query()
                ->with(['parent:id,name,slug'])
                ->withCount(['products', 'children'])
                ->orderBy('sort_order')
                ->orderBy('name');

            return DataTables::of($categories)
                ->addColumn('parent_name', fn (Category $category) => $category->parent?->name ?? '—')
                ->addColumn('children_count', fn (Category $category) => (int) $category->children_count)
                ->addColumn('status', function (Category $category) {
                    $btnClass = $category->status ? 'btn-success' : 'btn-danger';
                    $statusText = $category->status ? 'Active' : 'Inactive';

                    return '<button type="button" class="btn btn-sm toggle-active '.$btnClass.'" data-id="'.$category->id.'">'.$statusText.'</button>';
                })
                ->addColumn('action', function (Category $category) {
                    $imageUrl = $category->imageUrl() ?? '';

                    return '
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-primary edit-category"
                                data-id="'.$category->id.'"
                                data-name="'.e($category->name).'"
                                data-slug="'.e($category->slug).'"
                                data-parent_id="'.($category->parent_id ?? '').'"
                                data-sort_order="'.(int) $category->sort_order.'"
                                data-status="'.($category->status ? 1 : 0).'"
                                data-image_url="'.e($imageUrl).'"
                            >
                                <i class="mdi mdi-pencil-outline"></i> Edit
                            </button>
                            <button type="button" class="btn btn-sm btn-danger delete-category" data-id="'.$category->id.'">
                                <i class="mdi mdi-delete-outline"></i> Delete
                            </button>
                        </div>
                    ';
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('admin.pages.categories.index', [
            'parentOptions' => Category::parentSelectOptions(),
        ]);
    }

    public function parentOptions(Request $request)
    {
        $excludeId = $request->filled('exclude_id') ? (int) $request->input('exclude_id') : null;

        return response()->json([
            'success' => true,
            'data' => [
                'options' => Category::parentSelectOptions($excludeId),
            ],
        ]);
    }

    public function store(Request $request)
    {
        try {
            $this->saveCategory(new Category(), $request);

            return response()->json(['success' => true, 'message' => 'Category created successfully.']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function update(Request $request, Category $category)
    {
        try {
            $this->saveCategory($category, $request);

            return response()->json(['success' => true, 'message' => 'Category updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function destroy(Category $category)
    {
        $childIds = Category::query()->where('parent_id', $category->id)->pluck('id');
        $ids = $childIds->push($category->id);

        Product::query()->whereIn('category_id', $ids)->update(['category_id' => null]);
        Category::query()->whereIn('parent_id', $ids)->update(['parent_id' => null]);
        Category::query()->whereIn('id', $childIds)->delete();
        $category->delete();

        return response()->json(['success' => true, 'message' => 'Category deleted successfully.']);
    }

    public function toggleActive(Category $category)
    {
        $category->status = ! $category->status;
        $category->save();

        return response()->json(['success' => true, 'status' => (bool) $category->status]);
    }

    private function saveCategory(Category $category, Request $request): Category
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
            if (in_array($parentId, $category->selfAndDescendantIds(), true)) {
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

        return $category;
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
