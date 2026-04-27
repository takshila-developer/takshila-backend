<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ProductTypeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $types = ProductType::query()
                ->withCount(['products'])
                ->orderBy('sort_order')
                ->orderBy('name');

            return DataTables::of($types)
                ->addColumn('is_active', function (ProductType $type) {
                    $btnClass = $type->is_active ? 'btn-success' : 'btn-danger';
                    $statusText = $type->is_active ? 'Active' : 'Inactive';
                    return '<button class="btn btn-sm toggle-active ' . $btnClass . '" data-id="' . $type->id . '">' . $statusText . '</button>';
                })
                ->addColumn('action', function (ProductType $type) {
                    return '
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-primary edit-type"
                                data-id="' . $type->id . '"
                                data-name="' . e($type->name) . '"
                                data-slug="' . e($type->slug) . '"
                                data-sort_order="' . (int) $type->sort_order . '"
                                data-is_active="' . ($type->is_active ? 1 : 0) . '"
                            >
                                <i class="mdi mdi-pencil-outline"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-type" data-id="' . $type->id . '">
                                <i class="mdi mdi-delete-outline"></i> Delete
                            </button>
                        </div>
                    ';
                })
                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('admin.pages.product_types.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Accept user-friendly inputs; we normalize to a stable slug.
            'slug' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slugRaw = trim((string) ($data['slug'] ?? ''));
        $slug = Str::slug($slugRaw !== '' ? $slugRaw : $data['name'], '_');
        $slug = str_replace('-', '_', $slug);
        $slug = substr($slug, 0, 64);
        if ($slug === '' || !preg_match('/^[a-z0-9_]+$/', $slug)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid slug. Use letters, numbers, and underscore only.',
                'errors' => ['slug' => ['Invalid slug. Use letters, numbers, and underscore only.']],
            ], 422);
        }
        if (ProductType::query()->where('slug', $slug)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Slug already exists.',
                'errors' => ['slug' => ['Slug already exists.']],
            ], 422);
        }

        ProductType::create([
            'name' => $data['name'],
            'slug' => $slug,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return response()->json(['success' => true]);
    }

    public function update(Request $request, ProductType $productType)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Accept user-friendly inputs; we normalize to a stable slug.
            'slug' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slugRaw = trim((string) ($data['slug'] ?? ''));
        $newSlug = Str::slug($slugRaw !== '' ? $slugRaw : $data['name'], '_');
        $newSlug = str_replace('-', '_', $newSlug);
        $newSlug = substr($newSlug, 0, 64);
        if ($newSlug === '' || !preg_match('/^[a-z0-9_]+$/', $newSlug)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid slug. Use letters, numbers, and underscore only.',
                'errors' => ['slug' => ['Invalid slug. Use letters, numbers, and underscore only.']],
            ], 422);
        }
        if (ProductType::query()->where('slug', $newSlug)->where('id', '!=', $productType->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Slug already exists.',
                'errors' => ['slug' => ['Slug already exists.']],
            ], 422);
        }

        $oldSlug = $productType->slug;
        $productType->update([
            'name' => $data['name'],
            'slug' => $newSlug,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        // If slug changed, move per-type prompt template key in settings so it continues to apply.
        if ($oldSlug !== $newSlug) {
            $oldKey = Setting::imagePromptKeyForSlug($oldSlug);
            $newKey = Setting::imagePromptKeyForSlug($newSlug);
            $existing = Setting::get($oldKey);
            if ($existing !== null && Setting::get($newKey) === null) {
                Setting::set($newKey, $existing, 'text', Setting::GROUP_IMAGE_GENERATION);
                Setting::forget($oldKey);
            }
        }

        return response()->json(['success' => true]);
    }

    public function destroy(ProductType $productType)
    {
        $productTypeId = $productType->id;

        // Products have product_type_id FK with NULL ON DELETE, so this is safe.
        // But we still explicitly null it for clarity and to keep behavior consistent across DBs.
        Product::query()->where('product_type_id', $productTypeId)->update(['product_type_id' => null]);

        Setting::forget(Setting::imagePromptKeyForSlug($productType->slug));

        $productType->delete();

        return response()->json(['success' => true]);
    }

    public function toggleActive(ProductType $productType)
    {
        $productType->is_active = !$productType->is_active;
        $productType->save();

        return response()->json(['success' => true, 'is_active' => (bool) $productType->is_active]);
    }
}

