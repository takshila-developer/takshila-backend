<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\NotificationType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', Rule::in(NotificationType::categories())],
            'cursor' => ['sometimes', 'nullable', 'string'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);
        $query = $request->user()->notifications()->reorder()->orderByDesc('created_at')->orderByDesc('id');

        if (! empty($validated['category'])) {
            $query->where('data->category', $validated['category']);
        }

        $page = $query->cursorPaginate($perPage, ['*'], 'cursor', $validated['cursor'] ?? null);

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => collect($page->items())->map(fn (DatabaseNotification $notification) => $this->format($notification))->values(),
                'next_cursor' => $page->nextCursor()?->encode(),
                'prev_cursor' => $page->previousCursor()?->encode(),
                'per_page' => $page->perPage(),
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', Rule::in(NotificationType::categories())],
        ]);

        $query = $request->user()->unreadNotifications();

        if (! empty($validated['category'])) {
            $query->where('data->category', $validated['category']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $query->count(),
            ],
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
            'data' => [
                'notification' => $this->format($notification->refresh()),
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', Rule::in(NotificationType::categories())],
        ]);

        $query = $request->user()->unreadNotifications();

        if (! empty($validated['category'])) {
            $query->where('data->category', $validated['category']);
        }

        $query->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Notifications marked as read',
            'data' => [
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function format(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return [
            'id' => $notification->id,
            'type' => $data['type'] ?? null,
            'category' => $data['category'] ?? null,
            'text' => $data['text'] ?? null,
            'actor' => $data['actor'] ?? null,
            'link' => $data['link'] ?? null,
            'meta' => $data['meta'] ?? [],
            'read_at' => optional($notification->read_at)->toIso8601String(),
            'created_at' => optional($notification->created_at)->toIso8601String(),
        ];
    }
}
