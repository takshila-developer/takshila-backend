<?php

namespace App\Mail;

use App\Models\ArtisanApplication;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArtisanApplicationRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ArtisanApplication $application,
        public User $user,
        public string $rejectionReason,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Update on your Takshila artisan application',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.artisan-application-rejected',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
