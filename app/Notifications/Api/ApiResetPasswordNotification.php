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
        // Get frontend base URL - prioritize env variable, then config, then fallback
        $frontendBaseUrl = env('FRONTEND_BASE_URL');
        if (empty($frontendBaseUrl)) {
            $frontendBaseUrl = config('services.frontend_base_url');
        }
        if (empty($frontendBaseUrl)) {
            $frontendBaseUrl = 'https://takshila.cloud';
        }
        
        // Ensure no trailing slash
        $frontendBaseUrl = rtrim($frontendBaseUrl, '/');
        
        // Get user email
        $email = $notifiable->getEmailForPasswordReset();
        
        // Build frontend password reset URL: https://takshila.cloud/reset-password/:token?email={email}
        $url = $frontendBaseUrl . '/reset-password/' . $this->token . '?email=' . urlencode($email);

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

