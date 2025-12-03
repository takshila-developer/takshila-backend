<?php

namespace App\Notifications\Api;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApiResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * The password reset token.
     *
     * @var string
     */
    public $token;

    /**
     * Create a new notification instance.
     */
    public function __construct($token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        // Get API base URL - prioritize env variable, then config, then fallback
        $apiBaseUrl = env('API_BASE_URL');
        if (empty($apiBaseUrl)) {
            $apiBaseUrl = config('services.api_base_url');
        }
        if (empty($apiBaseUrl)) {
            $apiBaseUrl = config('app.url');
        }
        
        // Ensure no trailing slash
        $apiBaseUrl = rtrim($apiBaseUrl, '/');
        
        // Build API password reset URL
        $url = $apiBaseUrl . '/api/v1/password/reset?' . http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Reset Your Password - Takshila')
            ->view('emails.reset-password', [
                'notifiable' => $notifiable,
                'url' => $url
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return [
            //
        ];
    }
}

