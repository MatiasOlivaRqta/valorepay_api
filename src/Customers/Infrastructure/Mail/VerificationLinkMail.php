<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerificationLinkMail extends Mailable
{
    public function __construct(public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verify your ValorePay account');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verification-link-html', text: 'emails.verification-link');
    }
}
