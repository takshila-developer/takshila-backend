<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Artisan\PostService;
use App\Support\UnverifiedDesignLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
    ) {}

    public function mine(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $posts = Post::query()
            ->where('user_id', Auth::id())
            ->where('source', Post::SOURCE_STANDALONE)
            ->where('is_active', true)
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

    public function store(Request $request): JsonResponse
    {
        return $this->persist($request);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if (UnverifiedDesignLimit::isUnverified(Auth::user())) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        try {
            $post = $this->findOwnedStandalonePost($id);
            $validated = $this->validatePost($request, $post);
            $post = $this->postService->updateStandalone($post, $request, $validated);

            return response()->json([
                'success' => true,
                'message' => $post->is_published ? 'Post published successfully.' : 'Draft saved successfully.',
                'data' => ['post' => $this->postService->postPayload($post->fresh(['mediaItems', 'product']))],
            ]);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        } catch (\Exception $e) {
            Log::error('Post update failed', ['error' => $e->getMessage(), 'post_id' => $id, 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update post: '.$e->getMessage(),
            ], 500);
        }
    }

    private function persist(Request $request): JsonResponse
    {
        if (UnverifiedDesignLimit::isUnverified(Auth::user())) {
            return UnverifiedDesignLimit::deniedResponse();
        }

        try {
            $validated = $this->validatePost($request);
            $post = $this->postService->storeStandalone($request, $validated);

            return response()->json([
                'success' => true,
                'message' => $post->is_published ? 'Post published successfully.' : 'Draft saved successfully.',
                'data' => ['post' => $this->postService->postPayload($post->fresh(['mediaItems', 'product']))],
            ], 201);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        } catch (\Exception $e) {
            Log::error('Post create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create post: '.$e->getMessage(),
            ], 500);
        }
    }

    private function findOwnedStandalonePost(int $id): Post
    {
        $post = Post::with(['mediaItems', 'product'])->findOrFail($id);

        if ($post->user_id !== Auth::id()) {
            abort(403, 'You do not have permission to access this post.');
        }

        if ($post->source !== Post::SOURCE_STANDALONE || $post->product_id !== null) {
            abort(422, 'Only standalone feed posts can be edited here.');
        }

        return $post;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, ?Post $existing = null): array
    {
        $isDraft = $this->requestIsDraft($request);
        $publishing = ! $isDraft;

        $hasNewMedia = $request->hasFile('story_media') || $request->hasFile('content_media');
        $existingMedia = $existing?->getLegacyMediaMap(\App\Models\Media::COLLECTION_CONTENT) ?? [];
        $hasExistingMedia = $existingMedia !== [];

        $rules = [
            'title' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:5000'],
            'content_type' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'content_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'is_published' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'story_media' => ['nullable', 'array'],
            'content_media' => ['nullable', 'array'],
        ];

        if ($publishing && ! $hasNewMedia && ! $hasExistingMedia) {
            $rules['story_media'] = ['required_without:content_media', 'array', 'min:1'];
            $rules['content_media'] = ['required_without:story_media', 'array', 'min:1'];
            $this->postService->applyPostMediaFileRules($rules, $request, requireFiles: true);
        } elseif ($hasNewMedia) {
            $this->postService->applyPostMediaFileRules($rules, $request, requireFiles: false);
        }

        $validated = $request->validate($rules);

        if ($publishing && ! $hasNewMedia && ! $hasExistingMedia) {
            throw ValidationException::withMessages([
                'story_media' => ['Media is required to publish a feed post.'],
            ]);
        }

        if ($publishing && empty(trim((string) ($validated['caption'] ?? ''))) && ! $hasNewMedia && ! $hasExistingMedia) {
            throw ValidationException::withMessages([
                'caption' => ['Add a caption or media before publishing.'],
            ]);
        }

        $caption = trim((string) ($validated['caption'] ?? ''));
        $validated['title'] = filled($validated['title'] ?? null)
            ? $validated['title']
            : ($caption !== '' ? Str::limit($caption, 120) : ($isDraft ? 'Untitled draft' : 'Post'));
        $validated['is_published'] = ! $isDraft;

        return $validated;
    }

    private function requestIsDraft(Request $request): bool
    {
        if ($request->input('status') === 'draft') {
            return true;
        }

        if ($request->input('status') === 'published') {
            return false;
        }

        if ($request->has('is_published')) {
            return ! $request->boolean('is_published');
        }

        return $request->boolean('save_as_draft', false);
    }

    private function validationError(ValidationException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors(),
        ], 422);
    }
}
