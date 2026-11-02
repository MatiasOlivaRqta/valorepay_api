<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking;

use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\TwoFactorAlreadyEnabled;

final class StartTwoFactorLinkingHandler
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly TwoFactorEnrollment $enrollment,
    ) {}

    /** @throws TwoFactorAlreadyEnabled */
    public function handle(StartTwoFactorLinkingCommand $command): string
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFound;
        }

        $secret = $this->enrollment->generateSecret();
        $admin->startTwoFactorLinking($secret);
        $this->admins->save($admin);

        return $this->enrollment->qrCodeDataUri($secret, $admin->profile()->email->value);
    }
}
