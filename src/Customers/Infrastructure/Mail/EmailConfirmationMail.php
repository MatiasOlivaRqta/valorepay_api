<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class EmailConfirmationMail extends Mailable
{
    public function __construct(public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your ValorePay email');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.email-confirmation-html', text: 'emails.email-confirmation');
    }
}
