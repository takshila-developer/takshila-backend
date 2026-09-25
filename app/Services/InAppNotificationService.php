<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\NotificationType;
use Illuminate\Notifications\DatabaseNotification;

class InAppNotificationService
{
    /**
     * Store one in-app notification for another user.
     * A repeat call with the same dedupe key updates that row instead of inserting another.
     *
     * @param  array{id?: int|null, name?: string|null, username?: string|null, avatar?: string|null}|null  $actor
     * @param  array<string, mixed>  $meta
     */
    public function send(
        User $recipient,
        string $type,
        string $text,
        ?array $actor = null,
        ?string $link = null,
        array $meta = [],
        ?string $dedupeKey = null,
    ): ?DatabaseNotification {
        if ($this->isSelf($recipient, $actor)) {
            return null;
        }

        $category = NotificationType::categoryFor($type);
        $actor = $this->actor($actor);
        $payload = [
            'type' => $type,
            'category' => $category,
            'text' => $text,
            'actor' => $actor,
            'link' => $link,
            'meta' => $meta,
            'dedupe_key' => $dedupeKey,
        ];

        if ($dedupeKey) {
            $existing = $recipient->notifications()
                ->where('data->dedupe_key', $dedupeKey)
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'data' => $payload,
                    'read_at' => null,
                    'created_at' => now(),
                ])->save();

                return $existing->refresh();
            }
        }

        $recipient->notify(new PlatformNotification(
            $type,
            $category,
            $text,
            $actor,
            $link,
            $meta,
            $dedupeKey,
        ));

        return $recipient->notifications()->first();
    }

    /**
     * @param  array{id?: int|null, name?: string|null, username?: string|null, avatar?: string|null}|null  $actor
     */
    private function isSelf(User $recipient, ?array $actor): bool
    {
        if (! isset($actor['id'])) {
            return false;
        }

        return (int) $actor['id'] === (int) $recipient->id;
    }

    /**
     * @param  array{id?: int|null, name?: string|null, username?: string|null, avatar?: string|null}|null  $actor
     * @return array{id: int|null, name: string|null, username: string|null, avatar: string|null}|null
     */
    private function actor(?array $actor): ?array
    {
        if ($actor === null) {
            return null;
        }

        return [
            'id' => isset($actor['id']) ? (int) $actor['id'] : null,
            'name' => isset($actor['name']) ? (string) $actor['name'] : null,
            'username' => isset($actor['username']) ? (string) $actor['username'] : null,
            'avatar' => isset($actor['avatar']) ? (string) $actor['avatar'] : null,
        ];
    }
}
