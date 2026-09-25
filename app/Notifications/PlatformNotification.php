<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PlatformNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{id?: int|null, name?: string|null, username?: string|null, avatar?: string|null}|null  $actor
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $event,
        public string $category,
        public string $text,
        public ?array $actor = null,
        public ?string $link = null,
        public array $meta = [],
        public ?string $dedupeKey = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->event,
            'category' => $this->category,
            'text' => $this->text,
            'actor' => $this->actor,
            'link' => $this->link,
            'meta' => $this->meta,
            'dedupe_key' => $this->dedupeKey,
        ];
    }
}
