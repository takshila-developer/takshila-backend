<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogTopic;
use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function __construct(private readonly ImageUrlService $imageUrlService)
    {
    }

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->get('per_page', 10)));
        $blogs = Blog::with('topic:id,title,slug')
            ->where('is_published', true)
            ->latest('published_at')
            ->paginate($perPage, ['*'], 'page', $request->get('page', 1));

        $topics = BlogTopic::with([
            'latestPublishedBlog' => fn ($query) => $query->select([
                'id', 'topic_id', 'title', 'slug', 'meta_description', 'thumbnail', 'published_at',
            ]),
        ])->orderBy('title')->get()
            ->map(fn (BlogTopic $topic) => $this->topicListing($topic));

        return response()->json([
            'success' => true,
            'data' => [
                'blogs' => $blogs->getCollection()->map(fn (Blog $blog) => $this->blogListing($blog)),
                'topics' => $topics,
                'pagination' => [
                    'current_page' => $blogs->currentPage(),
                    'last_page' => $blogs->lastPage(),
                    'per_page' => $blogs->perPage(),
                    'total' => $blogs->total(),
                    'from' => $blogs->firstItem(),
                    'to' => $blogs->lastItem(),
                ],
            ],
        ]);
    }

    public function topic(string $slug)
    {
        try {
            $topic = BlogTopic::where('slug', $slug)->firstOrFail();
        } catch (ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Topic not found'], 404);
        }

        $blogs = $topic->blogs()
            ->where('is_published', true)
            ->latest('published_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'topic' => [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'slug' => $topic->slug,
                    'cover_image' => $topic->cover_image
                        ? $this->imageUrlService->getImageUrl($topic->cover_image)
                        : null,
                ],
                'blogs' => $blogs->map(fn (Blog $blog) => $this->blogSummary($blog)),
                'faqs' => $this->numberedFaqs($topic->faqs ?? []),
            ],
        ]);
    }

    public function show(string $slug)
    {
        try {
            $blog = Blog::with('topic:id,title,slug')
                ->where('slug', $slug)
                ->where('is_published', true)
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            return response()->json(['success' => false, 'message' => 'Blog not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => ['blog' => $this->blogDetail($blog)],
        ]);
    }

    private function topicListing(BlogTopic $topic): array
    {
        return [
            'id' => $topic->id,
            'title' => $topic->title,
            'slug' => $topic->slug,
            'cover_image' => $topic->cover_image
                ? $this->imageUrlService->getImageUrl($topic->cover_image)
                : null,
            'latest_blog' => $topic->latestPublishedBlog
                ? $this->blogSummary($topic->latestPublishedBlog)
                : null,
        ];
    }

    private function blogListing(Blog $blog): array
    {
        return array_merge($this->blogSummary($blog), [
            'author_name' => $blog->author_name,
            'author_about' => $blog->author_about,
            'author_image' => $blog->author_image
                ? $this->imageUrlService->getImageUrl($blog->author_image)
                : null,
            'meta_title' => $blog->meta_title,
            'canonical_url' => $blog->canonical_url,
            'content' => $blog->content,
            'left_cta_section' => $blog->left_cta_section,
            'sources' => $blog->sources ?? [],
            'citation_text' => $blog->citation_text,
            'topic' => $blog->topic ? [
                'id' => $blog->topic->id,
                'title' => $blog->topic->title,
                'slug' => $blog->topic->slug,
            ] : null,
            'created_at' => $blog->created_at?->format('Y-m-d H:i:s'),
        ]);
    }

    private function blogSummary(Blog $blog): array
    {
        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'meta_description' => $blog->meta_description,
            'thumbnail' => $blog->thumbnail
                ? $this->imageUrlService->getImageUrl($blog->thumbnail)
                : null,
            'published_at' => $blog->published_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function blogDetail(Blog $blog): array
    {
        return array_merge($this->blogListing($blog), [
            'sections' => $blog->sections ?? [],
            'updated_at' => $blog->updated_at?->format('Y-m-d H:i:s'),
        ]);
    }

    private function numberedFaqs(array $faqs): array
    {
        return collect($faqs)
            ->filter(fn ($faq) => is_array($faq)
                && isset($faq['question'], $faq['answer']))
            ->values()
            ->map(fn (array $faq, int $index) => [
                'number' => $index + 1,
                'question' => $faq['question'],
                'answer' => $faq['answer'],
            ])
            ->all();
    }
}
