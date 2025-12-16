<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Blog;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\S3StorageService;
use App\Services\ImageUrlService;
use Illuminate\Support\Facades\Log;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $blogs = Blog::select(['id', 'title', 'slug', 'thumbnail', 'is_published', 'published_at', 'created_at'])
                ->latest('created_at');
            $imageUrlService = new ImageUrlService();

            return DataTables::of($blogs)
                ->addColumn('thumbnail', function ($blog) use ($imageUrlService) {
                    if ($blog->thumbnail) {
                        $imageUrl = $imageUrlService->getImageUrl($blog->thumbnail);
                    } else {
                        $imageUrl = env('ASSET_URL') . '/assets/images/no-image.jpeg';
                    }
                    return '<img src="' . $imageUrl . '" alt="Blog Thumbnail" class="rounded" width="80">';
                })
                ->addColumn('is_published', function ($blog) {
                    $btnClass = $blog->is_published ? 'btn-success' : 'btn-secondary';
                    $statusText = $blog->is_published ? 'Published' : 'Draft';
                    return '<button class="btn btn-sm toggle-published ' . $btnClass . '" data-id="' . $blog->id . '">' . $statusText . '</button>';
                })
                ->editColumn('published_at', function ($blog) {
                    return $blog->published_at ? $blog->published_at->format('Y-m-d H:i') : 'N/A';
                })
                ->addColumn('action', function ($blog) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="' . route('admin.blogs.edit', $blog->id) . '">
                                <i class="bx bx-edit me-1"></i> Edit
                            </a>
                            <a class="dropdown-item delete-blog" href="javascript:void(0);" data-id="' . $blog->id . '">
                                <i class="bx bx-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->rawColumns(['thumbnail', 'is_published', 'action'])
                ->make(true);
        }
        return view('admin.pages.blogs.index');
    }

    public function create()
    {
        return view('admin.pages.blogs.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_published' => 'boolean',
            'published_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            toastr()->error(
                $validator->errors()->first(),
                ['title' => 'Validation Error!']
            );
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $slug = Str::slug($request->title);
        // Ensure slug is unique
        $originalSlug = $slug;
        $counter = 1;
        while (Blog::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            try {
                $s3Service = new S3StorageService();
                $image = $request->file('thumbnail');
                $fileName = 'blogs/thumbnail_' . uniqid() . '.' . $image->getClientOriginalExtension();
                $imageContent = file_get_contents($image->getRealPath());
                $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                if ($storageResult['success']) {
                    $thumbnailPath = $storageResult['path'];
                    $storageType = $storageResult['storage_type'] ?? 'unknown';
                    Log::info('Blog thumbnail stored successfully', [
                        'path' => $thumbnailPath,
                        'url' => $storageResult['url'],
                        'storage_type' => $storageType
                    ]);
                    
                    // Show info message if using local fallback
                    if ($storageType === 'local') {
                        Log::warning('Blog thumbnail stored locally (S3 fallback)', [
                            'path' => $thumbnailPath
                        ]);
                    }
                } else {
                    Log::error('Failed to store blog thumbnail', [
                        'error' => $storageResult['error']
                    ]);
                    throw new \Exception('Failed to store thumbnail: ' . ($storageResult['error'] ?? 'Unknown error'));
                }
            } catch (\Exception $e) {
                Log::error('Blog thumbnail storage failed', [
                    'error' => $e->getMessage()
                ]);
                toastr()->error('Failed to upload thumbnail: ' . $e->getMessage());
                return redirect()->back()->withInput();
            }
        }

        $publishedAt = null;
        if ($request->has('is_published') && $request->is_published) {
            $publishedAt = $request->published_at ? $request->published_at : now();
        }

        Blog::create([
            'title' => $request->title,
            'slug' => $slug,
            'content' => $request->content,
            'thumbnail' => $thumbnailPath,
            'is_published' => $request->has('is_published'),
            'published_at' => $publishedAt,
        ]);

        toastr()->success('Blog created successfully!');
        return redirect()->route('admin.blogs.index');
    }

    public function edit($id)
    {
        $blog = Blog::findOrFail($id);
        $imageUrlService = new ImageUrlService();
        $thumbnailUrl = $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null;
        return view('admin.pages.blogs.edit', compact('blog', 'thumbnailUrl'));
    }

    public function update(Request $request, $id)
    {
        $blog = Blog::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_published' => 'boolean',
            'published_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            toastr()->error(
                $validator->errors()->first(),
                ['title' => 'Validation Error!']
            );
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Update slug if title changed
        if ($blog->title !== $request->title) {
            $slug = Str::slug($request->title);
            $originalSlug = $slug;
            $counter = 1;
            while (Blog::where('slug', $slug)->where('id', '!=', $id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
            $blog->slug = $slug;
        }

        // Handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            try {
                $s3Service = new S3StorageService();
                $image = $request->file('thumbnail');
                $fileName = 'blogs/thumbnail_' . uniqid() . '.' . $image->getClientOriginalExtension();
                $imageContent = file_get_contents($image->getRealPath());
                $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                if ($storageResult['success']) {
                    $blog->thumbnail = $storageResult['path'];
                    $storageType = $storageResult['storage_type'] ?? 'unknown';
                    Log::info('Blog thumbnail updated successfully', [
                        'path' => $blog->thumbnail,
                        'url' => $storageResult['url'],
                        'storage_type' => $storageType
                    ]);
                    
                    // Show warning if using local fallback
                    if ($storageType === 'local') {
                        Log::warning('Blog thumbnail stored locally (S3 fallback)', [
                            'path' => $blog->thumbnail
                        ]);
                    }
                } else {
                    Log::error('Failed to store blog thumbnail', [
                        'error' => $storageResult['error']
                    ]);
                    throw new \Exception('Failed to store thumbnail: ' . ($storageResult['error'] ?? 'Unknown error'));
                }
            } catch (\Exception $e) {
                Log::error('Blog thumbnail storage failed', [
                    'error' => $e->getMessage()
                ]);
                toastr()->error('Failed to upload thumbnail: ' . $e->getMessage());
                return redirect()->back()->withInput();
            }
        }

        // Handle published_at
        $publishedAt = $blog->published_at;
        if ($request->has('is_published') && $request->is_published) {
            if (!$blog->is_published) {
                // If just now being published, set published_at
                $publishedAt = $request->published_at ? $request->published_at : now();
            } else {
                // If already published, update published_at if provided
                $publishedAt = $request->published_at ? $request->published_at : $blog->published_at;
            }
        } else {
            // If unpublishing, keep the published_at but mark as not published
            $publishedAt = $blog->published_at;
        }

        $blog->title = $request->title;
        $blog->content = $request->content;
        $blog->is_published = $request->has('is_published');
        $blog->published_at = $publishedAt;
        $blog->save();

        toastr()->success('Blog updated successfully!');
        return redirect()->route('admin.blogs.index');
    }

    public function destroy($id)
    {
        Blog::destroy($id);
        return response()->json(['success' => true]);
    }

    public function togglePublished(Request $request)
    {
        $blog = Blog::findOrFail($request->id);
        $blog->is_published = !$blog->is_published;
        
        if ($blog->is_published && !$blog->published_at) {
            $blog->published_at = now();
        }
        
        $blog->save();
        return response()->json(['status' => $blog->is_published]);
    }
}

