<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Models\Blog;
use App\Models\BlogTopic;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\S3StorageService;
use App\Services\ImageUrlService;
use App\Support\BlogSectionRenderer;
use App\Support\BlockRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\MessageBag;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $blogs = Blog::select(['id', 'title', 'author_name', 'slug', 'thumbnail', 'is_published', 'published_at', 'created_at'])
                ->latest('created_at');
            $imageUrlService = new ImageUrlService();

            return DataTables::of($blogs)
                ->addColumn('thumbnail', function ($blog) use ($imageUrlService) {
                    if ($blog->thumbnail) {
                        $imageUrl = $imageUrlService->getImageUrl($blog->thumbnail);
                        return '<img src="' . e($imageUrl) . '" alt="Blog Thumbnail" class="rounded" width="80" style="object-fit: cover;">';
                    }
                    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
                    return '<div class="rounded bg-light d-inline-flex align-items-center justify-content-center text-muted" style="width:80px;height:50px;overflow:hidden">' . $svg . '</div>';
                })
                ->addColumn('is_published', function ($blog) {
                    $btnClass = $blog->is_published ? 'btn-success' : 'btn-secondary';
                    $statusText = $blog->is_published ? 'Published' : 'Draft';
                    return '<button class="btn btn-sm toggle-published ' . $btnClass . '" data-id="' . $blog->id . '">' . $statusText . '</button>';
                })
                ->editColumn('published_at', function ($blog) {
                    return $blog->published_at ? $blog->published_at->format('Y-m-d H:i') : '—';
                })
                ->editColumn('created_at', function ($blog) {
                    return $blog->created_at ? $blog->created_at->format('Y-m-d H:i') : '—';
                })
                ->addColumn('action', function ($blog) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="' . route('admin.blogs.show', $blog->id) . '">
                                <i class="mdi mdi-eye-outline mr-1"></i> View
                            </a>
                            <a class="dropdown-item" href="' . route('admin.blogs.edit', $blog->id) . '">
                                <i class="mdi mdi-pencil-outline mr-1"></i> Edit
                            </a>
                            <a class="dropdown-item delete-blog text-danger" href="javascript:void(0);" data-id="' . $blog->id . '">
                                <i class="mdi mdi-delete-outline mr-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->editColumn('title', function ($blog) {
                    return '<a href="' . route('admin.blogs.show', $blog->id) . '" class="text-primary fw-medium">' . e(Str::limit($blog->title, 50)) . '</a>';
                })
                ->editColumn('author_name', function ($blog) {
                    return $blog->author_name ? e($blog->author_name) : '—';
                })
                ->rawColumns(['thumbnail', 'title', 'is_published', 'action'])
                ->make(true);
        }
        return view('admin.pages.blogs.index', [
            'faqs' => Blog::globalFaqs(),
            'blogOptions' => Blog::orderBy('title')->get(['id', 'title', 'is_published']),
        ]);
    }

    public function create()
    {
        return view('admin.pages.blogs.create', [
            'blog' => new Blog(),
            'authorImageUrl' => null,
            'topics' => BlogTopic::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $this->decodeSections($request);
        $this->normalizeSources($request);
        $validator = Validator::make($request->all(), $this->blogRules(), $this->blogMessages(), $this->blogAttributes());

        if ($validator->fails()) {
            return $this->validationFailed($request, $validator->errors());
        }

        $sections = $request->input('content_mode') === 'cms'
            ? BlockRegistry::normalizeSections($validator->validated()['sections'])
            : null;
        if ($request->input('content_mode') === 'cms' && $sections === []) {
            return $this->validationFailed($request, new MessageBag([
                'sections' => 'Add at least one section with a title or content block.',
            ]));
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

                return $this->saveFailed($request, 'Failed to upload the cover image: ' . $e->getMessage());
            }
        }

        $publishedAt = null;
        if ($request->has('is_published') && $request->is_published) {
            $publishedAt = $request->published_at ? $request->published_at : now();
        }

        $content = $sections === null
            ? $request->input('content')
            : app(BlogSectionRenderer::class)->render($sections);

        $authorImagePath = null;
        if ($request->hasFile('author_image')) {
            try {
                $authorImagePath = $this->storeAuthorImage($request->file('author_image'));
            } catch (\Exception $e) {
                Log::error('Blog author image storage failed', ['error' => $e->getMessage()]);

                return $this->saveFailed($request, 'Failed to upload the author photo: '.$e->getMessage());
            }
        }

        $blog = Blog::create([
            'topic_id' => $request->input('topic_id'),
            'title' => $request->title,
            'description' => $request->description,
            'author_name' => $request->author_name,
            'author_about' => $request->author_about,
            'author_image' => $authorImagePath,
            'meta_title' => $request->meta_title,
            'meta_description' => $request->meta_description,
            'canonical_url' => $request->canonical_url,
            'slug' => $slug,
            'content' => $content,
            'sections' => $sections,
            'left_cta_section' => $request->input('left_cta_section'),
            'sources' => $request->input('sources'),
            'citation_text' => $request->citation_text,
            'thumbnail' => $thumbnailPath,
            'is_published' => $request->has('is_published'),
            'published_at' => $publishedAt,
            'read_time' => $request->input('read_time'),
        ]);

        toastr()->success('Blog created successfully!');
        if ($request->expectsJson()) {
            // The editor keeps the writer in the article: the new post opens in its edit page.
            return response()->json([
                'success' => true,
                'message' => 'Blog created successfully!',
                'redirect' => route('admin.blogs.edit', $blog->id),
                'blog' => $this->savedBlogPayload($blog),
            ]);
        }

        return redirect()->route('admin.blogs.index');
    }

    /**
     * Handle inline image uploads from the CKEditor rich-text editor.
     *
     * Images are stored via S3 (with local fallback) instead of being embedded
     * as base64 inside the blog content. Returns the public URL in the JSON shape
     * expected by CKEditor's SimpleUploadAdapter: {"url": "..."} on success or
     * {"error": {"message": "..."}} on failure.
     */
    public function uploadImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'upload' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => ['message' => $validator->errors()->first('upload')],
            ], 422);
        }

        try {
            $s3Service = new S3StorageService();
            $image = $request->file('upload');
            $fileName = 'blogs/content_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $imageContent = file_get_contents($image->getRealPath());
            $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

            if (!($storageResult['success'] ?? false)) {
                throw new \Exception($storageResult['error'] ?? 'Unknown storage error');
            }

            $imageUrl = (new ImageUrlService())->getImageUrl($storageResult['path']);

            Log::info('Blog content image uploaded successfully', [
                'path' => $storageResult['path'],
                'storage_type' => $storageResult['storage_type'] ?? 'unknown',
            ]);

            return response()->json(['url' => $imageUrl]);
        } catch (\Exception $e) {
            Log::error('Blog content image upload failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => ['message' => 'Failed to upload image. Please try again.'],
            ], 500);
        }
    }

    public function show($id)
    {
        $blog = Blog::findOrFail($id);
        $imageUrlService = new ImageUrlService();
        $thumbnailUrl = $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null;
        $authorImageUrl = $blog->author_image ? $imageUrlService->getImageUrl($blog->author_image) : null;

        return view('admin.pages.blogs.show', compact('blog', 'thumbnailUrl', 'authorImageUrl'));
    }

    public function edit($id)
    {
        $blog = Blog::findOrFail($id);
        $imageUrlService = new ImageUrlService();
        $thumbnailUrl = $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null;
        $authorImageUrl = $blog->author_image ? $imageUrlService->getImageUrl($blog->author_image) : null;

        $topics = BlogTopic::orderBy('title')->get(['id', 'title']);

        return view('admin.pages.blogs.edit', compact('blog', 'thumbnailUrl', 'authorImageUrl', 'topics'));
    }

    public function update(Request $request, $id)
    {
        $blog = Blog::findOrFail($id);

        $this->decodeSections($request);
        $this->normalizeSources($request);
        $validator = Validator::make($request->all(), $this->blogRules(), $this->blogMessages(), $this->blogAttributes());

        if ($validator->fails()) {
            return $this->validationFailed($request, $validator->errors());
        }

        $sections = $request->input('content_mode') === 'cms'
            ? BlockRegistry::normalizeSections($validator->validated()['sections'])
            : null;
        if ($request->input('content_mode') === 'cms' && $sections === []) {
            return $this->validationFailed($request, new MessageBag([
                'sections' => 'Add at least one section with a title or content block.',
            ]));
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

                return $this->saveFailed($request, 'Failed to upload the cover image: ' . $e->getMessage());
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

        $content = $sections === null
            ? $request->input('content')
            : app(BlogSectionRenderer::class)->render($sections);

        $blog->title = $request->title;
        $blog->description = $request->description;
        $blog->topic_id = $request->input('topic_id');
        $blog->author_name = $request->author_name;
        $blog->author_about = $request->author_about;
        $blog->meta_title = $request->meta_title;
        $blog->meta_description = $request->meta_description;
        $blog->canonical_url = $request->canonical_url;
        $blog->content = $content;
        $blog->sections = $sections;
        $blog->left_cta_section = $request->input('left_cta_section');
        $blog->sources = $request->input('sources');
        $blog->citation_text = $request->citation_text;
        $blog->is_published = $request->has('is_published');
        $blog->published_at = $publishedAt;
        $blog->read_time = $request->input('read_time');

        if ($request->hasFile('author_image')) {
            try {
                $blog->author_image = $this->storeAuthorImage($request->file('author_image'));
            } catch (\Exception $e) {
                Log::error('Blog author image storage failed', ['error' => $e->getMessage()]);

                return $this->saveFailed($request, 'Failed to upload the author photo: '.$e->getMessage());
            }
        }

        $blog->save();

        if ($request->expectsJson()) {
            // Saving from the editor keeps the writer on the page.
            return response()->json([
                'success' => true,
                'message' => 'Blog updated successfully!',
                'blog' => $this->savedBlogPayload($blog),
            ]);
        }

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

    public function updateFaqs(Request $request)
    {
        $faqs = $request->input('faqs', []);
        $request->merge([
            'faqs' => array_values(array_filter(
                is_array($faqs) ? $faqs : [],
                fn ($faq) => is_array($faq)
                    && (trim((string) ($faq['question'] ?? '')) !== ''
                        || trim((string) ($faq['answer'] ?? '')) !== ''),
            )),
        ]);

        $validated = $request->validate([
            'faqs' => 'nullable|array|max:50',
            'faqs.*' => 'array',
            'faqs.*.question' => 'required|string|max:500',
            'faqs.*.answer' => 'required|string|max:5000',
            'faqs.*.blog_id' => 'nullable|integer|exists:blogs,id',
        ]);

        Blog::setGlobalFaqs(array_map(fn (array $faq) => [
            'question' => $faq['question'],
            'answer' => $faq['answer'],
            'blog_id' => isset($faq['blog_id']) ? (int) $faq['blog_id'] : null,
        ], $validated['faqs'] ?? []));

        return redirect()->route('admin.blogs.index')->with('success', 'Journal FAQs updated successfully.');
    }

    private function validationFailed(Request $request, MessageBag $errors): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $errors->first(), 'errors' => $errors->toArray()], 422);
        }

        toastr()->error($errors->first(), ['title' => 'Validation Error!']);

        return redirect()->back()->withErrors($errors)->withInput();
    }

    private function saveFailed(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 500);
        }

        toastr()->error($message);

        return redirect()->back()->withInput();
    }

    /** What the editor needs to stay in step with the saved record without reloading. */
    private function savedBlogPayload(Blog $blog): array
    {
        $imageUrlService = new ImageUrlService();

        return [
            'id' => $blog->id,
            'slug' => $blog->slug,
            'updated_at' => $blog->updated_at?->toIso8601String(),
            'published_at' => $blog->published_at?->format('Y-m-d\TH:i'),
            'thumbnail_url' => $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null,
            'author_image_url' => $blog->author_image ? $imageUrlService->getImageUrl($blog->author_image) : null,
        ];
    }

    private function decodeSections(Request $request): void
    {
        $sections = $request->input('sections');

        if (! is_string($sections)) {
            return;
        }

        $decoded = json_decode($sections, true);
        $request->merge([
            'sections' => json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null,
        ]);
    }

    private function normalizeSources(Request $request): void
    {
        $sources = $request->input('sources');
        if (! is_array($sources)) {
            return;
        }

        $request->merge([
            'sources' => array_values(array_filter($sources, function ($source): bool {
                if (! is_array($source)) {
                    return true;
                }

                return trim((string) ($source['title'] ?? '')) !== ''
                    || trim((string) ($source['href'] ?? '')) !== '';
            })),
        ]);
    }

    private function storeAuthorImage(UploadedFile $image): string
    {
        $fileName = 'blogs/author_'.uniqid().'.'.$image->extension();
        $imageContent = file_get_contents($image->getRealPath());
        if ($imageContent === false) {
            throw new \RuntimeException('Unable to read the uploaded author image.');
        }

        $result = (new S3StorageService())->storeFile(
            $fileName,
            $imageContent,
            'public',
        );

        if (! ($result['success'] ?? false) || empty($result['path'])) {
            throw new \RuntimeException('Failed to store author image: '.($result['error'] ?? 'Unknown storage error'));
        }

        return (string) $result['path'];
    }

    private function blogRules(): array
    {
        $href = ['nullable', 'string', 'max:2048', 'regex:'.BlockRegistry::HREF_PATTERN];

        return [
            'topic_id' => 'nullable|exists:blog_topics,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'author_name' => 'nullable|string|max:255',
            'author_about' => 'nullable|string|max:3000',
            'author_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'read_time' => 'nullable|string|max:50',
            'canonical_url' => 'nullable|url|max:500',
            'left_cta_section' => 'nullable|array',
            'left_cta_section.title' => 'nullable|string|max:200',
            'left_cta_section.text' => 'nullable|string|max:2000',
            'left_cta_section.button' => 'nullable|string|max:100',
            'left_cta_section.href' => $href,
            'sources' => 'nullable|array|max:30',
            'sources.*' => 'array',
            'sources.*.title' => 'nullable|string|max:500',
            'sources.*.href' => $href,
            'citation_text' => 'nullable|string|max:3000',
            'content_mode' => 'required|in:cms,legacy',
            'content' => 'required_if:content_mode,legacy|string|max:5242880',
            'sections' => 'required_if:content_mode,cms|nullable|array|max:40',
            'sections.*' => 'array',
            'sections.*.type' => 'nullable|string|in:content',
            'sections.*.title' => 'nullable|string|max:200',
            'sections.*.label' => 'nullable|string|max:120',
            'sections.*.anchor' => 'nullable|string|max:200',
            'sections.*.text' => 'nullable|string|max:2000',
            'sections.*.button' => 'nullable|string|max:100',
            'sections.*.href' => $href,
            'sections.*.show_heading' => 'nullable|boolean',
            'sections.*.numbered' => 'nullable|boolean',
            'sections.*.blocks' => 'nullable|array|max:60',
            'sections.*.blocks.*' => 'array',
            'sections.*.blocks.*.type' => 'required|string|in:'.implode(',', array_keys(BlockRegistry::TYPES)),
            'sections.*.blocks.*.body' => 'nullable|string|max:20000',
            'sections.*.blocks.*.text' => 'nullable|string|max:2000',
            'sections.*.blocks.*.button' => 'nullable|string|max:100',
            'sections.*.blocks.*.href' => $href,
            'sections.*.blocks.*.src' => ['nullable', 'string', 'max:2048', 'regex:'.BlockRegistry::IMAGE_SRC_PATTERN],
            'sections.*.blocks.*.alt' => 'nullable|string|max:300',
            'sections.*.blocks.*.variant' => 'nullable|string|in:box,quote',
            'sections.*.blocks.*.is_excerpt' => 'nullable|boolean',
            'sections.*.blocks.*.style' => 'nullable|string|in:bullets,numbered,takeaways,steps',
            'sections.*.blocks.*.label' => 'nullable|string|max:80',
            'sections.*.blocks.*.title' => 'nullable|string|max:200',
            'sections.*.blocks.*.caption' => 'nullable|string|max:200',
            'sections.*.blocks.*.note' => 'nullable|string|max:500',
            'sections.*.blocks.*.items' => 'nullable|array|max:100',
            'sections.*.blocks.*.items.*' => 'array',
            'sections.*.blocks.*.items.*.title' => 'nullable|string|max:300',
            'sections.*.blocks.*.items.*.body' => 'nullable|string|max:3000',
            'sections.*.blocks.*.items.*.q' => 'nullable|string|max:300',
            'sections.*.blocks.*.items.*.a' => 'nullable|string|max:3000',
            'sections.*.blocks.*.items.*.term' => 'nullable|string|max:200',
            'sections.*.blocks.*.items.*.definition' => 'nullable|string|max:2000',
            'sections.*.blocks.*.columns' => 'nullable|array|max:20',
            'sections.*.blocks.*.columns.*' => 'nullable|string|max:120',
            'sections.*.blocks.*.rows' => 'nullable|array|max:100',
            'sections.*.blocks.*.rows.*' => 'array',
            'sections.*.blocks.*.rows.*.*' => 'nullable|string|max:500',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'is_published' => 'boolean',
            'published_at' => 'nullable|date',
        ];
    }

    private function blogMessages(): array
    {
        $link = 'needs a full web address (https://…), a page path starting with / (like /design-studio) or a #section link, with no spaces.';

        return [
            'title.required' => 'Add a title for the article.',
            'canonical_url.url' => 'The canonical URL must be a full web address, like https://takshila.co/blog/your-post.',
            'left_cta_section.href.regex' => 'The left CTA button link '.$link,
            'sources.*.href.regex' => 'Source :position link '.$link,
            'sections.required_if' => 'Add at least one section with a title or content block.',
            'sections.max' => 'An article can have at most 40 sections.',
            'sections.*.href.regex' => 'Section :position: the CTA link '.$link,
            'sections.*.blocks.max' => 'Section :position can have at most 60 blocks.',
            'sections.*.blocks.*.type.in' => 'Section :position, block :second-position has an unknown block type.',
            'sections.*.blocks.*.href.regex' => 'Section :position, block :second-position: the button link '.$link,
            'sections.*.blocks.*.src.regex' => 'Section :position, block :second-position: the image address is not valid. Upload the image again.',
            'thumbnail.image' => 'The cover image must be a JPEG, PNG, GIF or WebP file.',
            'thumbnail.mimes' => 'The cover image must be a JPEG, PNG, GIF or WebP file.',
            'thumbnail.max' => 'The cover image must be 2 MB or smaller.',
            'author_image.image' => 'The author photo must be a JPEG, PNG, GIF or WebP file.',
            'author_image.mimes' => 'The author photo must be a JPEG, PNG, GIF or WebP file.',
            'author_image.max' => 'The author photo must be 2 MB or smaller.',
        ];
    }

    /** Readable names for the remaining default messages (e.g. "too long"); :position placeholders are filled per field. */
    private function blogAttributes(): array
    {
        return [
            'left_cta_section.title' => 'left CTA title',
            'left_cta_section.text' => 'left CTA text',
            'left_cta_section.button' => 'left CTA button label',
            'sources' => 'sources',
            'sources.*.title' => 'source :position title',
            'sections.*.title' => 'section :position heading',
            'sections.*.label' => 'section :position label',
            'sections.*.blocks.*.body' => 'text in section :position, block :second-position',
            'sections.*.blocks.*.title' => 'title in section :position, block :second-position',
            'sections.*.blocks.*.text' => 'text in section :position, block :second-position',
            'sections.*.blocks.*.button' => 'button label in section :position, block :second-position',
            'sections.*.blocks.*.caption' => 'caption in section :position, block :second-position',
            'sections.*.blocks.*.alt' => 'image description in section :position, block :second-position',
            'sections.*.blocks.*.items' => 'items in section :position, block :second-position',
            'sections.*.blocks.*.columns' => 'table columns in section :position, block :second-position',
            'sections.*.blocks.*.rows' => 'table rows in section :position, block :second-position',
        ];
    }
}

