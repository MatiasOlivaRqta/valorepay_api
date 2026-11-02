<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\ConfirmTwoFactorLinking;

use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\TwoFactorNotStarted;

final class ConfirmTwoFactorLinkingHandler
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly TwoFactorCodeVerifier $verifier,
    ) {}

    /**
     * @throws TwoFactorNotStarted
     * @throws InvalidTwoFactorCode
     */
    public function handle(ConfirmTwoFactorLinkingCommand $command): void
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
    }
}
