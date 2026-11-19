<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmTwoFactorLinking;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Application\Contracts\RecoveryCodeGeneratorInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ConfirmTwoFactorLinkingHandler
{
    private const RECOVERY_CODE_COUNT = 6;

    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly ClientTokensInterface $tokens,
        private readonly RecoveryCodeGeneratorInterface $recoveryCodeGenerator,
        private readonly PasswordHasherInterface $passwordHasher,
    ) {}

    public function handle(ConfirmTwoFactorLinkingCommand $command): TwoFactorLinked
    {
        $customer = $this->customers->findById(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;

        if (! $this->verifier->verify($customer->pendingTwoFactorSecretToConfirm(), $command->code)) {
            throw new InvalidTwoFactorCodeException;
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $customer = $customer->confirmTwoFactorLinking(array_map(
            fn (string $code): string => $this->passwordHasher->hash($code),
            $recoveryCodes,
        ));
        $this->customers->save($customer);
        $this->tokens->revokeTwoFactorTokens($customer->id());

        return new TwoFactorLinked($this->tokens->issueClientToken($customer->id()), $recoveryCodes);
    }

    /** @return list<string> */
    private function generateRecoveryCodes(): array
    {
        $codes = [];

        while (count($codes) < self::RECOVERY_CODE_COUNT) {
            $code = $this->recoveryCodeGenerator->generate();

            if (! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }
}
