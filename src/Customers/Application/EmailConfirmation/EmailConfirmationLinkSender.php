<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\EmailConfirmation;

use DateTimeImmutable;
use ValorePay\Customers\Application\Contracts\EmailConfirmationEmailSenderInterface;
use ValorePay\Customers\Application\Contracts\PasswordTokenGeneratorInterface;
use ValorePay\Customers\Domain\Customer\Customer;

final class EmailConfirmationLinkSender
{
    public function __construct(
        private readonly PasswordTokenGeneratorInterface $tokens,
        private readonly EmailConfirmationEmailSenderInterface $emails,
        private readonly string $linkUrl,
    ) {}

    public function issue(Customer $customer, DateTimeImmutable $now): EmailConfirmationLink
    {
        $token = $this->tokens->generate();

        return new EmailConfirmationLink(
            $customer->issueEmailConfirmationToken(hash('sha256', $token), $now),
            $this->linkUrl.'?token='.$token,
        );
    }

    public function send(EmailConfirmationLink $link): void
    {
        $this->emails->send($link->customer->email(), $link->link);
    }
}
