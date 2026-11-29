<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $downloadUrl,
        public string $headline = 'Get the CloudVault App',
        public string $messageBody = 'Your personal encrypted cloud storage workspace is ready. Download the CloudVault app below to get started.',
        public bool $isTest = false
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->isTest
            ? 'CloudVault SMTP & Logo Test Email'
            : 'Download CloudVault — Your Cloud Storage App';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.app-invite',
        );
    }
}
