<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogTopic;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogTopicController extends Controller
{
    public function index()
    {
        return view('admin.pages.blog-topics.index', [
            'topics' => BlogTopic::withCount('blogs')->orderBy('title')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.pages.blog-topics.form', [
            'topic' => new BlogTopic(),
            'coverImageUrl' => null,
            'blogOptions' => $this->blogOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['cover_image'] = $request->hasFile('cover_image')
            ? $this->storeCoverImage($request)
            : null;

        BlogTopic::create($data);

        return redirect()->route('admin.blog-topics.index')->with('success', 'Topic created successfully.');
    }

    public function edit(BlogTopic $blogTopic)
    {
        return view('admin.pages.blog-topics.form', [
            'topic' => $blogTopic,
            'coverImageUrl' => $blogTopic->cover_image
                ? app(ImageUrlService::class)->getImageUrl($blogTopic->cover_image)
                : null,
            'blogOptions' => $this->blogOptions(),
        ]);
    }

    public function update(Request $request, BlogTopic $blogTopic)
    {
        $data = $this->validatedData($request);
        if ($blogTopic->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug($data['title'], $blogTopic->id);
        }
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->storeCoverImage($request);
        }

        $blogTopic->update($data);

        return redirect()->route('admin.blog-topics.index')->with('success', 'Topic updated successfully.');
    }

    public function destroy(BlogTopic $blogTopic)
    {
        $blogTopic->delete();

        return redirect()->route('admin.blog-topics.index')->with('success', 'Topic deleted successfully.');
    }

    private function validatedData(Request $request): array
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

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'cover_image' => ($request->isMethod('post') ? 'required' : 'nullable').'|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'description' => 'nullable|string|max:5000',
            'coming_soon' => 'sometimes|boolean',
            'faqs' => 'nullable|array|max:50',
            'faqs.*' => 'array',
            'faqs.*.question' => 'required|string|max:500',
            'faqs.*.answer' => 'required|string|max:5000',
            'faqs.*.blog_id' => 'nullable|integer|exists:blogs,id',
        ]);

        $data['faqs'] = array_map(fn (array $faq) => [
            'question' => $faq['question'],
            'answer' => $faq['answer'],
            'blog_id' => isset($faq['blog_id']) ? (int) $faq['blog_id'] : null,
        ], $data['faqs'] ?? []);

        return $data;
    }

    private function blogOptions()
    {
        return Blog::orderBy('title')->get(['id', 'title', 'is_published']);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'topic';
        $slug = $baseSlug;
        $counter = 1;

        while (BlogTopic::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        return $slug;
    }

    private function storeCoverImage(Request $request): string
    {
        $image = $request->file('cover_image');
        $contents = file_get_contents($image->getRealPath());
        if ($contents === false) {
            throw new \RuntimeException('Unable to read the uploaded topic cover image.');
        }

        $result = (new S3StorageService())->storeFile(
            'blogs/topics/cover_'.uniqid().'.'.$image->extension(),
            $contents,
            'public',
        );

        if (! ($result['success'] ?? false) || empty($result['path'])) {
            throw new \RuntimeException('Failed to store topic cover image: '.($result['error'] ?? 'Unknown storage error'));
        }

        return (string) $result['path'];
    }
}
