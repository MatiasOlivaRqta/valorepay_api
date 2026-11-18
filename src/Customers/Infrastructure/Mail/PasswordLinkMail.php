<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class PasswordLinkMail extends Mailable
{
    public function __construct(public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Create your ValorePay password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-link-html', text: 'emails.password-link');
    }
}
