<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorCode;

use ValorePay\Access\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;

final class ConfirmTwoFactorCodeHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly TwoFactorAttemptLimiterInterface $attempts,
    ) {}

    public function handle(ConfirmTwoFactorCodeCommand $command): void
    {
        if ($this->attempts->isLockedOut($command->adminId)) {
            throw new TooManyTwoFactorAttemptsException;
        }

        $admin = $this->admins->findById(new AdminId($command->adminId)) ?? throw new AdminNotFoundException;

        if (! $this->verifier->verify($admin->twoFactorSecretToVerify(), $command->code)) {
            $this->attempts->recordFailure($command->adminId);

            throw new InvalidTwoFactorCodeException;
        }

        $this->attempts->clear($command->adminId);
    }
}
