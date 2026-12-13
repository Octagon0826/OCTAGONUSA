<?php

namespace App\Mail;

use App\Models\BusinessInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BusinessInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BusinessInvitation $invitation,
        public string $invitationUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan Bergabung ke ' . $this->invitation->business->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.business-invitation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
