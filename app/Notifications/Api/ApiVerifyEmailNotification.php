<?php

namespace App\Notifications\Api;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ApiVerifyEmailNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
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
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verify Your Email Address - Takshila')
            ->view('emails.verify-email', [
                'notifiable' => $notifiable,
                'verificationUrl' => $verificationUrl
            ]);
    }

    /**
     * Get the verification URL for API.
     */
    protected function verificationUrl($notifiable)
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
        
        // Generate signed URL
        $expires = now()->addMinutes(config('auth.verification.expire', 60));
        $fullUrl = URL::temporarySignedRoute(
            'api.verification.verify',
            $expires,
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
        
        // Replace the base URL with API base URL
        $appUrl = rtrim(config('app.url'), '/');
        return str_replace($appUrl, $apiBaseUrl, $fullUrl);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}

