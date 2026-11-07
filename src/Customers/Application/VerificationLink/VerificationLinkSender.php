<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerificationLink;

use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Domain\Customer\Customer;

final class VerificationLinkSender
{
    public function __construct(
        private readonly IdentityVerificationGatewayInterface $gateway,
        private readonly VerificationEmailSenderInterface $emails,
    ) {}

    public function send(Customer $customer): bool
    {
        try {
            $link = $this->gateway->createLink($customer->id(), $customer->profile()->type);
            $this->emails->send($customer->email(), $link);
        } catch (IdentityVerificationUnavailableException|VerificationEmailFailedException) {
            return false;
        }

        return true;
    }
}
