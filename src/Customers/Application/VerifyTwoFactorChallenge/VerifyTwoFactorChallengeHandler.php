<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerifyTwoFactorChallenge;

use DateTimeImmutable;
use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class VerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly ClientTokensInterface $tokens,
        private readonly PasswordHasherInterface $passwordHasher,
        private readonly CustomerAuditTrailInterface $auditTrail,
    ) {}

    public function handle(VerifyTwoFactorChallengeCommand $command): string
    {
        $customer = $this->customers->findById(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;

        if (! $this->verifier->verify($customer->twoFactorSecretToVerify(), $command->code)
            && ! $this->consumeMatchingRecoveryCode($customer, $command->code, $command->ipAddress)) {
            throw new InvalidTwoFactorCodeException;
        }

        $this->tokens->revokeTwoFactorTokens($customer->id());

        return $this->tokens->issueClientToken($customer->id());
    }

    private function consumeMatchingRecoveryCode(Customer $customer, string $code, string $ipAddress): bool
    {
        foreach ($customer->unusedRecoveryCodeHashes() as $hash) {
            if (! $this->passwordHasher->verify($code, $hash)) {
                continue;
            }

            $customer = $customer->consumeRecoveryCode($hash, new DateTimeImmutable);
            $this->customers->save($customer);
            $this->auditTrail->recordRecoveryCodeUsed($customer->id()->value, $ipAddress);

            return true;
        }

        return false;
    }
}
