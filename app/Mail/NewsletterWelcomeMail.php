<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class NewsletterWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to the Takshila Journal',
        );
    }

    public function content(): Content
    {
        $name = trim((string) $this->user->name);
        $firstName = $name !== '' ? Str::before($name, ' ') : 'there';

        return new Content(
            view: 'emails.newsletter-welcome',
            with: [
                'firstName' => $firstName,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'preferencesUrl' => rtrim((string) config('services.frontend.url', 'https://takshila.co'), '/'),
            ],
        );
    }
}
