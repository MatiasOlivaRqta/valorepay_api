<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerificationLink;

use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationRepositoryInterface;

final class VerificationLinkSender
{
    public function __construct(
        private readonly IdentityVerificationGatewayInterface $gateway,
        private readonly VerificationEmailSenderInterface $emails,
        private readonly KycVerificationRepositoryInterface $verifications,
    ) {}

    public function send(Customer $customer): bool
    {
        try {
            $session = $this->gateway->createSession($customer->id(), $customer->profile()->type);
            $this->verifications->save(KycVerification::start(
                $this->verifications->nextId(),
                $customer->id(),
                $session->sessionId,
            ));
            $this->emails->send($customer->email(), $session->url);
        } catch (IdentityVerificationUnavailableException|VerificationEmailFailedException) {
            return false;
        }

        return true;
    }
}
