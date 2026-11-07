<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\PasswordLinkEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;

final class FakePasswordLinkEmailSender implements PasswordLinkEmailSenderInterface
{
    /** @var list<array{email: string, link: string, inTransaction: bool}> */
    public array $sent = [];

    public bool $failing = false;

    public ?FakeTransactionManager $transactions = null;

    public function send(string $email, string $link): void
    {
        if ($this->failing) {
            throw new VerificationEmailFailedException;
        }

        $this->sent[] = ['email' => $email, 'link' => $link, 'inTransaction' => $this->transactions?->inTransaction ?? false];
    }
}
