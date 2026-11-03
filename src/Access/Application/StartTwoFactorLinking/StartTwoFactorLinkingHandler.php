<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\StartTwoFactorLinking;

use ValorePay\Access\Application\Contracts\TwoFactorEnrollmentInterface;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;

final class StartTwoFactorLinkingHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly TwoFactorEnrollmentInterface $enrollment,
    ) {}

    /** @throws TwoFactorAlreadyEnabledException */
    public function handle(StartTwoFactorLinkingCommand $command): string
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        $secret = $this->enrollment->generateSecret();
        $admin->startTwoFactorLinking($secret);
        $this->admins->save($admin);

        return $this->enrollment->qrCodeDataUri($secret, $admin->profile()->email->value);
    }
}
