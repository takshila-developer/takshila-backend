<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class TagController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $tags = Tag::query()
                ->withCount('products')
                ->orderBy('category')
                ->orderBy('name');

            return DataTables::of($tags)
                ->addColumn('category_label', fn (Tag $tag) => $tag->category ? e($tag->category) : '<span class="text-muted">—</span>')
                ->addColumn('status', function (Tag $tag) {
                    $btnClass = $tag->is_active ? 'btn-success' : 'btn-danger';
                    $statusText = $tag->is_active ? 'Active' : 'Inactive';

                    return '<button type="button" class="btn btn-sm toggle-active '.$btnClass.'" data-id="'.$tag->id.'">'.$statusText.'</button>';
                })
                ->addColumn('action', function (Tag $tag) {
                    return '
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-primary edit-tag"
                                data-id="'.$tag->id.'"
                                data-name="'.e($tag->name).'"
                                data-slug="'.e($tag->slug).'"
                                data-category="'.e($tag->category ?? '').'"
                                data-status="'.($tag->is_active ? 1 : 0).'"
                            >
                                <i class="mdi mdi-pencil-outline"></i> Edit
                            </button>
                            <button type="button" class="btn btn-sm btn-danger delete-tag" data-id="'.$tag->id.'">
                                <i class="mdi mdi-delete-outline"></i> Delete
                            </button>
                        </div>
                    ';
                })
                ->rawColumns(['category_label', 'status', 'action'])
                ->make(true);
        }

        return view('admin.pages.tags.index', [
            'existingCategories' => Tag::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->push('Platform')
                ->unique()
                ->sort()
                ->values(),
        ]);
    }

    public function store(Request $request)
    {
        try {
            $this->saveTag(new Tag(), $request);

            return response()->json(['success' => true, 'message' => 'Tag created successfully.']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function update(Request $request, Tag $tag)
    {
        try {
            $this->saveTag($tag, $request);

            return response()->json(['success' => true, 'message' => 'Tag updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();

        return response()->json(['success' => true, 'message' => 'Tag deleted successfully.']);
    }

    public function toggleActive(Tag $tag)
    {
        $tag->is_active = ! $tag->is_active;
        $tag->save();

        return response()->json(['success' => true, 'status' => (bool) $tag->is_active]);
    }

    private function saveTag(Tag $tag, Request $request): Tag
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug(filled($data['slug'] ?? null) ? $data['slug'] : $data['name'], '');
        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => ['Invalid slug.'],
            ]);
        }

        $slugQuery = Tag::query()->where('slug', $slug);
        if ($tag->exists) {
            $slugQuery->where('id', '!=', $tag->id);
        }
        if ($slugQuery->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['Slug already exists.'],
            ]);
        }

        $tag->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'category' => filled($data['category'] ?? null) ? trim($data['category']) : null,
            'is_active' => $request->boolean('is_active'),
        ]);
        $tag->save();

        return $tag;
    }
}
