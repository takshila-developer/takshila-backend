<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Artisan\PostService;
use App\Support\UnverifiedDesignLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $posts = Post::query()
            ->where('user_id', Auth::id())
            ->with(['mediaItems', 'product'])
            ->withEngagementStats()
            ->latest('created_at')
            ->paginate($perPage);

        $items = $posts->getCollection()
            ->map(fn (Post $post) => $this->postService->postPayload($post))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'posts' => $items,
                'pagination' => [
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                    'per_page' => $posts->perPage(),
                    'total' => $posts->total(),
                ],
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $post = $this->findOwnedPost($id);

        return response()->json([
            'success' => true,
            'data' => ['post' => $this->postService->postPayload($post)],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (UnverifiedDesignLimit::isUnverified(Auth::user())) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        try {
            $validated = $this->validateStandalonePost($request, requireMedia: true);
            $post = $this->postService->storeStandalone($request, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Post created successfully.',
                'data' => ['post' => $this->postService->postPayload($post->fresh(['mediaItems', 'product']))],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Standalone post create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create post: '.$e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if (UnverifiedDesignLimit::isUnverified(Auth::user())) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        try {
            $post = $this->findOwnedPost($id);
            $validated = $this->validateStandalonePost($request, requireMedia: false);
            $post = $this->postService->updateStandalone($post, $request, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Post updated successfully.',
                'data' => ['post' => $this->postService->postPayload($post->fresh(['mediaItems', 'product']))],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Post update failed', ['error' => $e->getMessage(), 'post_id' => $id, 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update post: '.$e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $post = $this->findOwnedPost($id);

        if ($post->source === Post::SOURCE_PRODUCT && $post->product_id) {
            return response()->json([
                'success' => false,
                'message' => 'Product-linked posts are managed from the product form.',
            ], 422);
        }

        $post->update(['is_published' => false, 'is_active' => false]);
        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post removed successfully.',
        ]);
    }

    private function findOwnedPost(int $id): Post
    {
        $post = Post::with(['mediaItems', 'product'])->findOrFail($id);

        if ($post->user_id !== Auth::id()) {
            abort(403, 'You do not have permission to access this post.');
        }

        return $post;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStandalonePost(Request $request, bool $requireMedia): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:5000'],
            'content_type' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'content_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'is_published' => ['sometimes', 'boolean'],
        ];

        $this->postService->applyPostMediaFileRules($rules, $request, $requireMedia);

        return $request->validate($rules);
    }
}
