<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\VerifyTwoFactorChallenge;

use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\IssuedToken;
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
    ) {}

    /**
     * @throws TwoFactorNotEnabledException
     * @throws InvalidTwoFactorCodeException
     */
    public function handle(VerifyTwoFactorChallengeCommand $command): IssuedToken
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        $secret = $admin->twoFactorSecretToVerify();

        if (! $this->verifier->verify($secret, $command->code)) {
            throw new InvalidTwoFactorCodeException;
        }

        $this->twoFactorTokens->revokeFor($admin->id());

        $token = $this->accessTokens->issueFor($admin->id());

        $this->auditTrail->record($admin->id()->value, AuditedAction::LoggedIn, $command->ipAddress);

        return $token;
    }
}
