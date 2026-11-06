<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class LaravelVerificationEmailSender implements VerificationEmailSenderInterface
{
    public function send(string $email, string $link): void
    {
        try {
            Mail::to($email)->send(new VerificationLinkMail($link));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Verification email failed.');

            throw new VerificationEmailFailedException(previous: $exception);
        }
    }
}
