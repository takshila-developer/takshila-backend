<?php

namespace App\Services;

use App\Models\Engagement;
use App\Models\Post;
use App\Models\Product;
use App\Support\EngageableType;
use App\Support\UnverifiedDesignLimit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EngagementService
{
    public function __construct(
        private readonly ImageUrlService $imageUrlService,
        private readonly PlatformNotificationDispatcher $notifications,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function listFor(string $engageableType, int $id): array
    {
        $engageable = $this->resolveEngageable($engageableType, $id);
        $this->assertReadable($engageable);

        $engagements = Engagement::with('user')
            ->where('engageable_type', $engageable->getMorphClass())
            ->where('engageable_id', $engageable->getKey())
            ->latest()
            ->get();

        $likes = $engagements->where('type', 'like')->map(fn ($engagement) => $this->formatLike($engagement));
        $comments = $engagements->where('type', 'comment')->map(fn ($engagement) => $this->formatComment($engagement));
        $ratings = $engagements->where('type', 'rating')->map(fn ($engagement) => $this->formatRating($engagement));

        $user = Auth::guard('sanctum')->user();
        $userLiked = $user && $engagements
            ->where('type', 'like')
            ->where('user_id', $user->id)
            ->isNotEmpty();

        return [
            'engageable_type' => $engageableType,
            'engageable_id' => $engageable->getKey(),
            'likes' => [
                'count' => $likes->count(),
                'is_liked' => (bool) $userLiked,
                'list' => $likes->values(),
            ],
            'comments' => [
                'count' => $comments->count(),
                'list' => $comments->values(),
            ],
            'ratings' => [
                'count' => $ratings->count(),
                'average' => $ratings->count() > 0 ? round($ratings->avg('rating'), 2) : 0,
                'list' => $ratings->values(),
            ],
        ];
    }

    /**
     * @return array{payload: array<string, mixed>, status: int}
     */
    public function engage(Request $request, string $engageableType, int $id): array
    {
        $validated = $this->validateEngageRequest($request);
        $engageable = $this->resolveEngageable($engageableType, $id);
        $this->assertEngageable($engageable);

        $userId = (int) Auth::id();
        $type = $validated['type'];

        if ($type === 'comment' && UnverifiedDesignLimit::isUnverified(Auth::user())) {
            return [
                'status' => 403,
                'payload' => UnverifiedDesignLimit::deniedPayload(),
            ];
        }

        $morphType = $engageable->getMorphClass();
        $engageableId = (int) $engageable->getKey();

        return match ($type) {
            'like' => $this->handleLike($engageable, $morphType, $engageableId, $userId, $request),
            'comment' => $this->handleComment($engageable, $morphType, $engageableId, $userId, $validated['comment']),
            'rating' => $this->handleRating($engageable, $morphType, $engageableId, $userId, $validated),
            default => throw ValidationException::withMessages(['type' => ['Invalid engagement type.']]),
        };
    }

    /**
     * @return array{payload: array<string, mixed>, status: int}
     */
    public function engageFromBody(Request $request): array
    {
        $request->validate([
            'engageable_type' => 'required|string|in:product,post',
            'engageable_id' => 'required|integer|min:1',
        ]);

        return $this->engage(
            $request,
            (string) $request->input('engageable_type'),
            (int) $request->input('engageable_id'),
        );
    }

    public function resolveEngageable(string $engageableType, int $id): Model
    {
        return EngageableType::resolve($engageableType, $id);
    }

    private function validateEngageRequest(Request $request): array
    {
        return $request->validate([
            'type' => 'required|string|in:like,comment,rating',
            'status' => 'required_if:type,like|nullable',
            'comment' => 'required_if:type,comment|nullable|string|max:1000',
            'rating' => 'required_if:type,rating|nullable|numeric|min:0|max:10',
        ], [
            'type.required' => 'Engagement type is required',
            'type.in' => 'Engagement type must be one of: like, comment, rating',
            'status.required_if' => 'Status is required for like type',
            'comment.required_if' => 'Comment is required for comment type',
            'rating.required_if' => 'Rating is required for rating type',
            'rating.numeric' => 'Rating must be a number',
            'rating.min' => 'Rating must be at least 0',
            'rating.max' => 'Rating must be at most 10',
        ]);
    }

    private function assertReadable(Model $engageable): void
    {
        if ($engageable instanceof Product) {
            if (! $engageable->is_active) {
                throw new HttpException(404, 'Product not found or not available');
            }

            return;
        }

        if ($engageable instanceof Post) {
            if (! $engageable->is_published || ! $engageable->is_active) {
                throw new HttpException(404, 'Post not found or not available');
            }
        }
    }

    private function assertEngageable(Model $engageable): void
    {
        $this->assertReadable($engageable);
    }

    /**
     * @return array{payload: array<string, mixed>, status: int}
     */
    private function handleLike(Model $engageable, string $morphType, int $engageableId, int $userId, Request $request): array
    {
        $status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN);

        $engagement = Engagement::query()
            ->where('engageable_type', $morphType)
            ->where('engageable_id', $engageableId)
            ->where('user_id', $userId)
            ->where('type', 'like')
            ->first();

        if ($status) {
            if (! $engagement) {
                Engagement::create([
                    'user_id' => $userId,
                    'engageable_type' => $morphType,
                    'engageable_id' => $engageableId,
                    'type' => 'like',
                ]);
                $statusCode = 201;
                $this->notifyOwner($engageable, $userId, 'like');
            } else {
                $statusCode = 200;
            }
            $liked = true;
            $message = 'Liked successfully';
        } else {
            if ($engagement) {
                $engagement->delete();
            }
            $statusCode = 200;
            $liked = false;
            $message = 'Unliked successfully';
        }

        $engageable = $this->reloadWithStats($engageable);

        return [
            'status' => $statusCode,
            'payload' => [
                'success' => true,
                'message' => $message,
                'data' => array_merge([
                    'type' => 'like',
                    'liked' => $liked,
                    'engageable_type' => EngageableType::labelFor($engageable),
                    'engageable_id' => $engageable->getKey(),
                ], $this->countsPayload($engageable)),
            ],
        ];
    }

    /**
     * @return array{payload: array<string, mixed>, status: int}
     */
    private function handleComment(Model $engageable, string $morphType, int $engageableId, int $userId, string $comment): array
    {
        $engagement = Engagement::create([
            'user_id' => $userId,
            'engageable_type' => $morphType,
            'engageable_id' => $engageableId,
            'type' => 'comment',
            'comment' => $comment,
        ]);
        $engagement->load('user');
        $this->notifyOwner($engageable, $userId, 'comment');

        $engageable = $this->reloadWithStats($engageable);

        return [
            'status' => 201,
            'payload' => [
                'success' => true,
                'message' => 'Comment added successfully',
                'data' => array_merge([
                    'type' => 'comment',
                    'engageable_type' => EngageableType::labelFor($engageable),
                    'engageable_id' => $engageable->getKey(),
                    'comment' => $this->formatComment($engagement),
                ], $this->countsPayload($engageable)),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{payload: array<string, mixed>, status: int}
     */
    private function handleRating(Model $engageable, string $morphType, int $engageableId, int $userId, array $validated): array
    {
        $engagement = Engagement::updateOrCreate(
            [
                'user_id' => $userId,
                'engageable_type' => $morphType,
                'engageable_id' => $engageableId,
                'type' => 'rating',
            ],
            [
                'comment' => $validated['comment'] ?? null,
                'rating' => $validated['rating'],
            ]
        );
        $engagement->load('user');
        $this->notifyOwner($engageable, $userId, 'rating');

        $engageable = $this->reloadWithStats($engageable);

        return [
            'status' => 200,
            'payload' => [
                'success' => true,
                'message' => 'Rating submitted successfully',
                'data' => array_merge([
                    'type' => 'rating',
                    'engageable_type' => EngageableType::labelFor($engageable),
                    'engageable_id' => $engageable->getKey(),
                    'review' => $this->formatRating($engagement),
                    'average_rating' => $engageable->getAverageRating(),
                ], $this->countsPayload($engageable)),
            ],
        ];
    }

    private function notifyOwner(Model $engageable, int $actorId, string $engagementType): void
    {
        $actor = Auth::user() ?? \App\Models\User::query()->find($actorId);
        if (! $actor) {
            return;
        }

        $this->notifications->engagementCreated($engageable, $actor, $engagementType);
    }

    private function reloadWithStats(Model $engageable): Model
    {
        if (method_exists($engageable, 'scopeWithEngagementStats')) {
            return $engageable::withEngagementStats()->findOrFail($engageable->getKey());
        }

        return $engageable->fresh();
    }

    /**
     * @return array<string, int>
     */
    private function countsPayload(Model $engageable): array
    {
        return [
            'comments_count' => $engageable->getCommentsCount(),
            'ratings_count' => $engageable->getRatingsCount(),
            'likes_count' => $engageable->getLikesCount(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLike(Engagement $engagement): array
    {
        return [
            'id' => $engagement->id,
            'user' => $this->formatUser($engagement),
            'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatComment(Engagement $engagement): array
    {
        return [
            'id' => $engagement->id,
            'user' => $this->formatUser($engagement),
            'comment' => $engagement->comment,
            'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRating(Engagement $engagement): array
    {
        return [
            'id' => $engagement->id,
            'user' => $this->formatUser($engagement),
            'comment' => $engagement->comment,
            'rating' => $engagement->rating,
            'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(Engagement $engagement): array
    {
        $avatar = $engagement->user->avatar ?? null;

        return [
            'id' => $engagement->user->id ?? null,
            'name' => $engagement->user->name ?? 'Unknown User',
            'username' => $engagement->user->username ?? null,
            'avatar' => $avatar ? $this->imageUrlService->getImageUrl($avatar) : null,
        ];
    }
}
