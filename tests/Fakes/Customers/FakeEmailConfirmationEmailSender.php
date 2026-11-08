<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\EmailConfirmationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class FakeEmailConfirmationEmailSender implements EmailConfirmationEmailSenderInterface
{
    /** @var list<array{email: string, link: string}> */
    public array $sent = [];

    public bool $failing = false;

    public function send(string $email, string $link): void
    {
        if ($this->failing) {
            throw new VerificationEmailFailedException;
        }

        $this->sent[] = ['email' => $email, 'link' => $link];
    }
}
