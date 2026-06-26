<?php

namespace App\Mail;

use App\Models\ArtisanApplication;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArtisanApplicationApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ArtisanApplication $application,
        public User $user,
        public string $portalUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Takshila artisan application has been approved',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.artisan-application-approved',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
