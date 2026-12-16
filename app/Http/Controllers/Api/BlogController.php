<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogTopic;
use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class BlogController extends Controller
{
    public function __construct(private readonly ImageUrlService $imageUrlService)
    {
    }

    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->get('per_page', 10)));
        $latestBlogColumns = [
            'id', 'topic_id', 'title', 'slug', 'meta_description', 'content',
            'author_name', 'thumbnail', 'published_at',
        ];
        if (Schema::hasColumn('blogs', 'description')) {
            $latestBlogColumns[] = 'description';
        }
        if (Schema::hasColumn('blogs', 'read_time')) {
            $latestBlogColumns[] = 'read_time';
        }

        $blogs = Blog::with('topic:id,title,slug')
            ->where('is_published', true)
            ->latest('published_at')
            ->paginate($perPage, ['*'], 'page', $request->get('page', 1));

        $topics = BlogTopic::withCount([
            'blogs as published_blogs_count' => fn ($query) => $query->where('is_published', true),
        ])->with([
            'latestPublishedBlog' => fn ($query) => $query->select($latestBlogColumns),
        ])->orderBy('title')->get()
            ->map(fn (BlogTopic $topic) => $this->topicListing($topic));
        $totalAnswers = Blog::where('is_published', true)
            ->get(['sections'])
            ->sum(fn (Blog $blog) => $blog->answer_count);

        return response()->json([
            'success' => true,
            'data' => [
                'blogs' => $blogs->getCollection()->map(fn (Blog $blog) => $this->blogListing($blog)),
                'topics' => $topics,
                'total_answers' => (int) $totalAnswers,
                'faqs' => $this->journalFaqs(),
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
                    'description' => $topic->description,
                    'coming_soon' => $topic->coming_soon,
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
            'description' => $topic->description,
            'coming_soon' => $topic->coming_soon,
            'blog_count' => (int) $topic->published_blogs_count,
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
            'excerpt' => $blog->excerpt,
            'read_time' => $blog->read_time,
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
            'description' => $blog->description,
            'slug' => $blog->slug,
            'meta_description' => $blog->meta_description,
            'read_time' => $blog->read_time,
            'author_name' => $blog->author_name,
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

    /**
     * Journal-page FAQs with their optional linked blog resolved. A link to a
     * blog that is missing or unpublished is returned as null.
     */
    private function journalFaqs(): array
    {
        $faqs = Blog::globalFaqs();
        $linkedBlogs = $this->linkedBlogs($faqs);

        return array_map(fn (array $faq) => [
            'question' => $faq['question'],
            'answer' => $faq['answer'],
            'blog' => $this->linkedBlog($faq, $linkedBlogs),
        ], $faqs);
    }

    private function numberedFaqs(array $faqs): array
    {
        $faqs = collect($faqs)
            ->filter(fn ($faq) => is_array($faq)
                && isset($faq['question'], $faq['answer']))
            ->values();
        $linkedBlogs = $this->linkedBlogs($faqs->all());

        return $faqs
            ->map(fn (array $faq, int $index) => [
                'number' => $index + 1,
                'question' => $faq['question'],
                'answer' => $faq['answer'],
                'blog' => $this->linkedBlog($faq, $linkedBlogs),
            ])
            ->all();
    }

    /** Published blogs referenced by the FAQs' blog_id, keyed by id (one query). */
    private function linkedBlogs(array $faqs): Collection
    {
        $blogIds = collect($faqs)->pluck('blog_id')->filter()->unique()->values();

        return $blogIds->isEmpty()
            ? collect()
            : Blog::whereIn('id', $blogIds)
                ->where('is_published', true)
                ->get(['id', 'title', 'slug'])
                ->keyBy('id');
    }

    /** A missing or unpublished linked blog resolves to null. */
    private function linkedBlog(array $faq, Collection $linkedBlogs): ?array
    {
        $blog = isset($faq['blog_id']) ? $linkedBlogs->get((int) $faq['blog_id']) : null;

        return $blog ? [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
        ] : null;
    }
}
