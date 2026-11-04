<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\VerifyTwoFactorChallenge;

use DateTimeImmutable;
use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;

final class VerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly AccessTokenIssuerInterface $accessTokens,
        private readonly TwoFactorTokensInterface $twoFactorTokens,
        private readonly AuditTrailInterface $auditTrail,
        private readonly PasswordHasherInterface $passwordHasher,
    ) {}

    /**
     * @throws TwoFactorNotEnabledException
     * @throws InvalidTwoFactorCodeException
     */
    public function handle(VerifyTwoFactorChallengeCommand $command): IssuedToken
    {
        $admin = $this->findAdmin($command->adminId);
        $this->verifyCode($admin, $command->code, $command->ipAddress);

        $this->twoFactorTokens->revokeFor($admin->id());

        $token = $this->accessTokens->issueFor($admin->id());

        $this->auditTrail->record($admin->id()->value, AuditedAction::LoggedIn, $command->ipAddress);

        return $token;
    }

    private function findAdmin(string $adminId): Admin
    {
        $admin = $this->admins->findById(new AdminId($adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        return $admin;
    }

    private function verifyCode(Admin $admin, string $code, string $ipAddress): void
    {
        $secret = $admin->twoFactorSecretToVerify();

        if ($this->verifier->verify($secret, $code)) {
            return;
        }

        if ($this->consumeMatchingRecoveryCode($admin, $code, $ipAddress)) {
            return;
        }

        throw new InvalidTwoFactorCodeException;
    }

    private function consumeMatchingRecoveryCode(Admin $admin, string $code, string $ipAddress): bool
    {
        foreach ($admin->unusedRecoveryCodeHashes() as $hash) {
            if (! $this->passwordHasher->verify($code, $hash)) {
                continue;
            }

            $admin->consumeRecoveryCode($hash, new DateTimeImmutable);
            $this->admins->save($admin);
            $this->auditTrail->record($admin->id()->value, AuditedAction::RecoveryCodeUsed, $ipAddress);

            return true;
        }

        return false;
    }
}
