<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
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
                    'data' => [
                        'query' => $term,
                        'products' => [],
                        'people' => [],
                        'posts' => [],
                        'blogs' => [],
                    ],
                ]);
            }

            $limit = (int) ($validated['limit'] ?? self::DEFAULT_LIMIT);
            $like = '%'.$this->escapeLike($term).'%';
            $imageUrlService = app(ImageUrlService::class);

            return response()->json([
                'success' => true,
                'data' => [
                    'query' => $term,
                    'products' => $this->searchProducts($term, $like, $limit, $imageUrlService),
                    'people' => $this->searchPeople($term, $like, $limit, $imageUrlService),
                    'posts' => $this->searchPosts($term, $like, $limit, $imageUrlService),
                    'blogs' => $this->searchBlogs($term, $like, $limit, $imageUrlService),
                ],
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
     * @return list<array<string, mixed>>
     */
    private function searchProducts(string $term, string $like, int $limit, ImageUrlService $images): array
    {
        $products = Product::query()
            ->where('is_community_uploaded', true)
            ->where('is_active', true)
            ->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('details', 'like', $like)
                    ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                    ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like));
            })
            ->with(['user:id,name,username', 'mediaItems'])
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'name', $term))
            ->limit($limit)
            ->get();

        return $products->map(function (Product $product) use ($images) {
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
        })->all();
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
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'username', $term, 'name'))
            ->limit($limit)
            ->get();

        return $users->map(function (User $user) use ($images) {
            $bio = trim((string) ($user->bio ?? ''));
            $subtitle = $bio !== ''
                ? Str::limit($bio, 80)
                : ($user->location ?: null);

            return [
                'type' => 'person',
                'id' => $user->id,
                'title' => $user->name ?: $user->username,
                'subtitle' => $subtitle ? $subtitle : '@'.$user->username,
                'image' => $user->avatar ? $images->getImageUrl($user->avatar) : null,
                'username' => $user->username,
            ];
        })->all();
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
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'title', $term))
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
            ->tap(fn (Builder $q) => $this->applyRelevanceOrder($q, 'title', $term))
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

    private function applyRelevanceOrder(Builder $query, string $primaryColumn, string $term, ?string $secondaryColumn = null): void
    {
        $prefix = $this->escapeLike($term).'%';
        $bindings = [$term, $prefix];

        $sql = "CASE
            WHEN {$primaryColumn} = ? THEN 0
            WHEN {$primaryColumn} LIKE ? THEN 1";

        if ($secondaryColumn) {
            $sql .= " WHEN {$secondaryColumn} = ? THEN 2 WHEN {$secondaryColumn} LIKE ? THEN 3";
            $bindings[] = $term;
            $bindings[] = $prefix;
        }

        $sql .= ' ELSE 9 END';

        $query->orderByRaw($sql, $bindings)->orderByDesc('created_at');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
