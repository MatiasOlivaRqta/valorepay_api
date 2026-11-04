<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorLinking;

use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;

final class ConfirmTwoFactorLinkingHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly AccessTokenIssuerInterface $accessTokens,
        private readonly TwoFactorTokensInterface $twoFactorTokens,
    ) {}

    /**
     * @throws TwoFactorNotStartedException
     * @throws InvalidTwoFactorCodeException
     */
    public function handle(ConfirmTwoFactorLinkingCommand $command): IssuedToken
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        $secret = $admin->pendingTwoFactorSecretToConfirm();

        if (! $this->verifier->verify($secret, $command->code)) {
            throw new InvalidTwoFactorCodeException;
        }

        $admin->confirmTwoFactorLinking([]);
        $this->admins->save($admin);
        $this->twoFactorTokens->revokeFor($admin->id());

        return $this->accessTokens->issueFor($admin->id());
    }
}
