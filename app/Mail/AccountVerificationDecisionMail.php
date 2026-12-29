<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountVerificationDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public bool $approved,
        public string $headline,
        public string $summary,
        public ?string $reason = null,
        public ?string $actionUrl = null,
        public string $actionLabel = 'Open Dashboard',
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->approved ? 'Documents Approved' : 'Document Verification Update';

        return new Envelope(
            subject: "{$prefix} — Medical Lab Connect",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-verification-decision',
        );
    }
}
