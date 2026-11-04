<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorLinking;

use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\RecoveryCodeGeneratorInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;

final class ConfirmTwoFactorLinkingHandler
{
    private const RECOVERY_CODE_COUNT = 6;

    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly AccessTokenIssuerInterface $accessTokens,
        private readonly TwoFactorTokensInterface $twoFactorTokens,
        private readonly RecoveryCodeGeneratorInterface $recoveryCodeGenerator,
        private readonly PasswordHasherInterface $passwordHasher,
    ) {}

    /**
     * @throws TwoFactorNotStartedException
     * @throws InvalidTwoFactorCodeException
     */
    public function handle(ConfirmTwoFactorLinkingCommand $command): TwoFactorLinked
    {
        $admin = $this->findAdmin($command->adminId);
        $this->verifyCode($admin, $command->code);
        $recoveryCodes = $this->generateRecoveryCodes();

        $admin->confirmTwoFactorLinking($this->hashRecoveryCodes($recoveryCodes));
        $this->admins->save($admin);
        $this->twoFactorTokens->revokeFor($admin->id());

        return new TwoFactorLinked($this->accessTokens->issueFor($admin->id()), $recoveryCodes);
    }

    private function findAdmin(string $adminId): Admin
    {
        $admin = $this->admins->findById(new AdminId($adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        return $admin;
    }

    private function verifyCode(Admin $admin, string $code): void
    {
        $secret = $admin->pendingTwoFactorSecretToConfirm();

        if (! $this->verifier->verify($secret, $code)) {
            throw new InvalidTwoFactorCodeException;
        }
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

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code): string => $this->passwordHasher->hash($code), $codes);
    }
}
