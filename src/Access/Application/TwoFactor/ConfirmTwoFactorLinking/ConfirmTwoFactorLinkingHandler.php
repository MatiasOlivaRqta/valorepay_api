<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\ConfirmTwoFactorLinking;

use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Application\Auth\LogIn\AccessTokenIssuer;
use ValorePay\Access\Application\Auth\LogIn\IssuedToken;
use ValorePay\Access\Application\Auth\LogIn\TwoFactorTokens;
use ValorePay\Access\Application\TwoFactor\InvalidTwoFactorCode;
use ValorePay\Access\Application\TwoFactor\TwoFactorCodeVerifier;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\TwoFactorNotStarted;

final class ConfirmTwoFactorLinkingHandler
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly TwoFactorCodeVerifier $verifier,
        private readonly AccessTokenIssuer $accessTokens,
        private readonly TwoFactorTokens $twoFactorTokens,
    ) {}

    /**
     * @throws TwoFactorNotStarted
     * @throws InvalidTwoFactorCode
     */
    public function handle(ConfirmTwoFactorLinkingCommand $command): IssuedToken
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFound;
        }

        $secret = $admin->pendingTwoFactorSecretToConfirm();

        if (! $this->verifier->verify($secret, $command->code)) {
            throw new InvalidTwoFactorCode;
        }

        $admin->confirmTwoFactorLinking();
        $this->admins->save($admin);
        $this->twoFactorTokens->revokeFor($admin->id());

        return $this->accessTokens->issueFor($admin->id());
    }
}
