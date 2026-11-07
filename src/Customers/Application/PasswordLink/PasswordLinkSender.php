<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\PasswordLink;

use DateTimeImmutable;
use ValorePay\Customers\Application\Contracts\PasswordLinkEmailSenderInterface;
use ValorePay\Customers\Application\Contracts\PasswordTokenGeneratorInterface;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Domain\Customer\Customer;

final class PasswordLinkSender
{
    public function __construct(
        private readonly PasswordTokenGeneratorInterface $tokens,
        private readonly PasswordLinkEmailSenderInterface $emails,
        private readonly string $linkUrl,
    ) {}

    public function issue(Customer $customer, DateTimeImmutable $now): PasswordLink
    {
        $token = $this->tokens->generate();

        return new PasswordLink(
            $customer->issuePasswordToken(hash('sha256', $token), $now),
            $this->linkUrl.'?token='.$token,
        );
    }

    public function send(PasswordLink $link): void
    {
        try {
            $this->emails->send($link->customer->email(), $link->link);
        } catch (VerificationEmailFailedException) {
            return;
        }
    }
}
