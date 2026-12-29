<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComplaintResponseMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $complaintTitle,
        public string $statusLabel,
        public ?string $resolutionNotes = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Update on Your Inquiry: {$this->complaintTitle} — Medical Lab Connect",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.complaint-response',
        );
    }
}
