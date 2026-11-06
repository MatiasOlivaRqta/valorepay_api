<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class FakeVerificationEmailSender implements VerificationEmailSenderInterface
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
