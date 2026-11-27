<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use App\Services\ImageUrlService;
use App\Services\ProductMediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    private const MIN_QUERY_LENGTH = 2;

    private const DEFAULT_LIMIT = 5;

    private const MAX_LIMIT = 10;

    private const SUGGESTION_LIMIT = 6;

    /**
     * Public global search — Products, People, Posts, Blogs only.
     * Privacy: active/community/published content; no email/phone/PII.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'q' => 'required|string|max:100',
                'limit' => 'sometimes|integer|min:1|max:'.self::MAX_LIMIT,
            ]);

            $term = trim($validated['q']);
            if (mb_strlen($term) < self::MIN_QUERY_LENGTH) {
                return response()->json([
                    'success' => true,
                    'data' => array_merge([
                        'query' => $term,
                        'products' => [],
                        'people' => [],
                        'posts' => [],
                        'blogs' => [],
                    ], $this->discoverPayload($term)),
                ]);
            }

            $limit = (int) ($validated['limit'] ?? self::DEFAULT_LIMIT);
            $like = '%'.$this->escapeLike($term).'%';
            $imageUrlService = app(ImageUrlService::class);

            $productSearch = $this->searchProducts($term, $like, $limit, $imageUrlService);
            $products = $productSearch['results'];
            $people = $this->searchPeople($term, $like, $limit, $imageUrlService);
            $posts = $this->searchPosts($term, $like, $limit, $imageUrlService);
            $blogs = $this->searchBlogs($term, $like, $limit, $imageUrlService);

            return response()->json([
                'success' => true,
                'data' => array_merge([
                    'query' => $term,
                    'products' => $products,
                    'people' => $people,
                    'posts' => $posts,
                    'blogs' => $blogs,
                    'meta' => [
                        'total' => count($products) + count($people) + count($posts) + count($blogs),
                        'products_total' => $productSearch['total'],
                    ],
                ], $this->discoverPayload($term)),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Global search API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to search',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Category + tag suggestions for empty state and typeahead chips.
     */
    public function suggestions(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'q' => 'sometimes|nullable|string|max:100',
            ]);

            $term = trim((string) ($validated['q'] ?? ''));

            return response()->json([
                'success' => true,
                'data' => array_merge([
                    'query' => $term,
                ], $this->discoverPayload($term)),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Search suggestions API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to load suggestions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Shared discover payload for both homepage search UIs.
     *
     * @return array{suggestions: list<array<string, mixed>>, tags: list<array<string, mixed>>, popular_categories: list<array<string, mixed>>}
     */
    private function discoverPayload(string $term): array
    {
        $tags = $this->buildTags($term);
        $popularCategories = $this->buildPopularCategories($term);

        return [
            'tags' => $tags,
            'popular_categories' => $popularCategories,
            // Back-compat for older clients that expect a flat suggestions list.
            'suggestions' => array_values(array_merge(
                array_map(fn (array $category) => [
                    'type' => 'category',
                    'id' => $category['id'],
                    'label' => $category['label'],
                    'slug' => $category['slug'],
                    'query' => $category['query'],
                ], $popularCategories),
                $tags
            )),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTags(string $term): array
    {
        $hasTerm = mb_strlen($term) >= 1;
        $like = $hasTerm ? '%'.$this->escapeLike($term).'%' : null;

        $tagsQuery = Tag::query()
            ->where('is_active', true)
            ->orderBy('name');

        if ($hasTerm) {
            $tagsQuery->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like);
            });
        }

        return $tagsQuery
            ->limit(self::SUGGESTION_LIMIT)
            ->get(['id', 'name', 'slug'])
            ->map(fn (Tag $tag) => [
                'type' => 'tag',
                'id' => $tag->id,
                'label' => $tag->name,
                'slug' => $tag->slug,
                'query' => $tag->name,
            ])
            ->all();
    }

    /**
     * Jewellery leaf categories ranked by active community product count.
     *
     * @return list<array<string, mixed>>
     */
    private function buildPopularCategories(string $term): array
    {
        $hasTerm = mb_strlen($term) >= 1;
        $like = $hasTerm ? '%'.$this->escapeLike($term).'%' : null;
        $rootId = Category::jewelleryRootId();

        $categoriesQuery = Category::query()
            ->active()
            ->when(
                $rootId,
                fn (Builder $q) => $q->where('parent_id', $rootId),
                fn (Builder $q) => $q->whereNotNull('parent_id')
            )
            ->withCount([
                'products as product_count' => function (Builder $q) {
                    $q->where('is_community_uploaded', true)
                        ->where('is_active', true);
                },
            ])
            ->orderByDesc('product_count')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($hasTerm) {
            $categoriesQuery->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like);
            });
        }

        return $categoriesQuery
            ->limit(4)
            ->get()
            ->map(fn (Category $category) => [
                'type' => 'category',
                'id' => $category->id,
                'label' => $category->name,
                'name' => $category->name,
                'slug' => $category->slug,
                'query' => $category->name,
                'image' => $category->imageUrl(),
                'product_count' => (int) ($category->product_count ?? 0),
            ])
            ->all();
    }

    /**
     * Match product fields OR products created by people whose name/username matches.
     *
     * @return array{results: list<array<string, mixed>>, total: int}
     */
    private function searchProducts(string $term, string $like, int $limit, ImageUrlService $images): array
    {
        $query = Product::query()
            ->where('is_community_uploaded', true)
            ->where('is_active', true)
            ->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('details', 'like', $like)
                    ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                    ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like))
                    ->orWhereHas('user', function (Builder $u) use ($like) {
                        $u->where('active', true)
                            ->where(function (Builder $inner) use ($like) {
                                $inner->where('username', 'like', $like)
                                    ->orWhere('name', 'like', $like);
                            });
                    });
            });

        $total = (clone $query)->count();
        $products = $query
            ->with(['user:id,name,username', 'mediaItems'])
            ->tap(fn (Builder $q) => $this->applyProductRelevanceOrder($q, $term))
            ->limit($limit)
            ->get();

        return [
            'results' => $products->map(fn (Product $product) => $this->mapProductResult($product, $images))->all(),
            'total' => $total,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchPeople(string $term, string $like, int $limit, ImageUrlService $images): array
    {
        $users = User::query()
            ->where('active', true)
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->where(function (Builder $q) use ($like) {
                $q->where('username', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('bio', 'like', $like)
                    ->orWhere('location', 'like', $like);
            })
            ->select(['id', 'name', 'username', 'avatar', 'bio', 'location', 'created_at'])
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'users.username', $term, 'users.name'))
            ->limit($limit)
            ->get();

        $productsByUser = Product::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->where('is_community_uploaded', true)
            ->where('is_active', true)
            ->with('mediaItems')
            ->latest()
            ->get()
            ->groupBy('user_id')
            ->map(fn ($group) => $group->take(3));

        return $users->map(function (User $user) use ($images, $productsByUser) {
            $bio = trim((string) ($user->bio ?? ''));
            $subtitle = $bio !== ''
                ? Str::limit($bio, 80)
                : ($user->location ?: null);

            $products = $productsByUser->get($user->id, collect());

            return [
                'type' => 'person',
                'id' => $user->id,
                'title' => $user->name ?: $user->username,
                'subtitle' => $subtitle ? $subtitle : '@'.$user->username,
                'image' => $user->avatar ? $images->getImageUrl($user->avatar) : null,
                'username' => $user->username,
                'products' => $products
                    ->map(function (Product $product) use ($images, $user) {
                        $product->setRelation('user', $user);

                        return $this->mapProductResult($product, $images);
                    })
                    ->values()
                    ->all(),
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapProductResult(Product $product, ImageUrlService $images): array
    {
        $username = $product->user?->username;

        return [
            'type' => 'product',
            'id' => $product->id,
            'title' => $product->name ?: 'Untitled',
            'subtitle' => $username
                ? '@'.$username
                : ($product->user?->name ?: null),
            'image' => $images->getProductImageUrl($product),
            'slug' => $product->slug,
        ];
    }

    /**
     * Product ranking: name match first, then creator exact/prefix match.
     */
    private function applyProductRelevanceOrder(Builder $query, string $term): void
    {
        $escaped = $this->escapeLike($term);
        $prefix = $escaped.'%';
        $wordStart = '% '.$escaped.'%';
        $lowerTerm = mb_strtolower($term);

        $query->orderByRaw(
            "CASE
                WHEN LOWER(products.name) = ? THEN 0
                WHEN products.name LIKE ? THEN 1
                WHEN products.name LIKE ? THEN 2
                WHEN EXISTS (
                    SELECT 1 FROM users
                    WHERE users.id = products.user_id
                      AND users.active = 1
                      AND (LOWER(users.username) = ? OR LOWER(users.name) = ?)
                ) THEN 3
                WHEN EXISTS (
                    SELECT 1 FROM users
                    WHERE users.id = products.user_id
                      AND users.active = 1
                      AND (users.username LIKE ? OR users.name LIKE ?)
                ) THEN 4
                ELSE 9
            END",
            [$lowerTerm, $prefix, $wordStart, $lowerTerm, $lowerTerm, $prefix, $prefix]
        )->orderByDesc('created_at');
    }

    /**
     * Standalone feed posts only (product-synced posts are covered by product search).
     *
     * @return list<array<string, mixed>>
     */
    private function searchPosts(string $term, string $like, int $limit, ImageUrlService $images): array
    {
        $posts = Post::query()
            ->forFeed()
            ->where('source', Post::SOURCE_STANDALONE)
            ->where(function (Builder $q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('caption', 'like', $like);
            })
            ->with(['user:id,name,username,avatar', 'mediaItems'])
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'posts.title', $term))
            ->limit($limit)
            ->get();

        return $posts->map(function (Post $post) use ($images) {
            $entries = ProductMediaStorage::entriesForApi(
                $post->getLegacyMediaMap(Media::COLLECTION_CONTENT)
            );
            $image = $entries[0]['url'] ?? null;
            $username = $post->user?->username;
            $caption = trim((string) ($post->caption ?? ''));

            return [
                'type' => 'post',
                'id' => $post->id,
                'title' => $post->title ?: 'Post',
                'subtitle' => $caption !== ''
                    ? Str::limit($caption, 80)
                    : ($username ? '@'.$username : null),
                'image' => $image,
                'username' => $username,
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchBlogs(string $term, string $like, int $limit, ImageUrlService $images): array
    {
        $blogs = Blog::query()
            ->where('is_published', true)
            ->where(function (Builder $q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('author_name', 'like', $like)
                    ->orWhere('content', 'like', $like);
            })
            ->select(['id', 'title', 'author_name', 'slug', 'thumbnail', 'published_at', 'created_at'])
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'blogs.title', $term, 'blogs.author_name'))
            ->limit($limit)
            ->get();

        return $blogs->map(function (Blog $blog) use ($images) {
            return [
                'type' => 'blog',
                'id' => $blog->id,
                'title' => $blog->title,
                'subtitle' => $blog->author_name
                    ? 'By '.$blog->author_name
                    : null,
                'image' => $blog->thumbnail ? $images->getImageUrl($blog->thumbnail) : null,
                'slug' => $blog->slug,
            ];
        })->all();
    }

    /**
     * Ranking: case-insensitive exact → prefix → word start → contains.
     */
    private function applyRelevanceOrder(Builder $query, string $primaryColumn, string $term, ?string $secondaryColumn = null): void
    {
        $escaped = $this->escapeLike($term);
        $prefix = $escaped.'%';
        $wordStart = '% '.$escaped.'%';
        $lowerTerm = mb_strtolower($term);

        $bindings = [$lowerTerm, $prefix, $wordStart];

        $sql = "CASE
            WHEN LOWER({$primaryColumn}) = ? THEN 0
            WHEN {$primaryColumn} LIKE ? THEN 1
            WHEN {$primaryColumn} LIKE ? THEN 2";

        if ($secondaryColumn) {
            $sql .= " WHEN LOWER({$secondaryColumn}) = ? THEN 3
                      WHEN {$secondaryColumn} LIKE ? THEN 4
                      WHEN {$secondaryColumn} LIKE ? THEN 5";
            $bindings[] = $lowerTerm;
            $bindings[] = $prefix;
            $bindings[] = $wordStart;
        }

        $sql .= ' ELSE 9 END';

        $query->orderByRaw($sql, $bindings)->orderByDesc('created_at');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
