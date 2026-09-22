<?php

namespace App\Notifications\Api;

use Illuminate\Notifications\Messages\MailMessage;

class EmailVerificationReminderNotification extends ApiVerifyEmailNotification
{
    public function __construct(public readonly int $day)
    {
        parent::__construct();
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reminder: Verify your email - Takshila')
            ->view('emails.verify-email', [
                'notifiable' => $notifiable,
                'verificationUrl' => $this->verificationUrl($notifiable),
                'reminderDay' => $this->day,
            ]);
    }
}
