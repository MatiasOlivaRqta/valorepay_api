<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Mail;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use ValorePay\Customers\Application\Contracts\EmailConfirmationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class LaravelEmailConfirmationEmailSender implements EmailConfirmationEmailSenderInterface
{
    public function send(string $email, string $link): void
    {
        try {
            Mail::to($email)->send(new EmailConfirmationMail($link));
        } catch (TransportExceptionInterface $exception) {
            throw new VerificationEmailFailedException(previous: $exception);
        }
    }
}
