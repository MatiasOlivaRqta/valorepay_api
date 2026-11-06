<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Infrastructure\Mail\LaravelVerificationEmailSender;
use ValorePay\Customers\Infrastructure\Mail\VerificationLinkMail;

const VERIFICATION_LINK = 'https://verify.didit.me/session/abc';

it('sends the verification link to the customer', function (): void {
    Mail::fake();

    app(LaravelVerificationEmailSender::class)->send('acme@valorepay.test', VERIFICATION_LINK);

    Mail::assertSent(VerificationLinkMail::class, static fn (VerificationLinkMail $mail): bool => $mail->hasTo('acme@valorepay.test')
        && str_contains($mail->render(), VERIFICATION_LINK));
});

it('raises the exception and logs the failure when the email fails', function (): void {
    Log::spy();
    Mail::shouldReceive('to')->andThrow(new TransportException('connection refused'));

    try {
        app(LaravelVerificationEmailSender::class)->send('acme@valorepay.test', VERIFICATION_LINK);
        $this->fail('The sender did not raise the exception.');
    } catch (VerificationEmailFailedException) {
        Log::shouldHaveReceived('error')->once();
    }
});

it('keeps the query string of the link intact', function (): void {
    $link = 'https://verify.didit.me/session/abc?lang=en&source=email';

    expect((new VerificationLinkMail($link))->render())->toContain($link);
});
