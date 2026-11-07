<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use ValorePay\Customers\Application\Contracts\PasswordLinkEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class LaravelPasswordLinkEmailSender implements PasswordLinkEmailSenderInterface
{
    public function send(string $email, string $link): void
    {
        try {
            Mail::to($email)->send(new PasswordLinkMail($link));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Password link email failed.');

            throw new VerificationEmailFailedException(previous: $exception);
        }
    }
}
