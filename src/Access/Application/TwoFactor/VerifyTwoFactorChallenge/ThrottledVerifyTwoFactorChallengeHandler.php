<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge;

use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Application\Auth\LogIn\IssuedToken;
use ValorePay\Access\Application\Auth\LogIn\TwoFactorTokens;
use ValorePay\Access\Application\TwoFactor\InvalidTwoFactorCode;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\TwoFactorNotEnabled;

final class ThrottledVerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly VerifyTwoFactorChallengeHandler $verifyChallenge,
        private readonly TwoFactorAttemptLimiter $attempts,
        private readonly TwoFactorTokens $twoFactorTokens,
    ) {}

    /**
     * @throws AdminNotFound
     * @throws TwoFactorNotEnabled
     * @throws InvalidTwoFactorCode
     * @throws TooManyTwoFactorAttempts
     */
    public function handle(VerifyTwoFactorChallengeCommand $command): IssuedToken
    {
        if ($this->attempts->isLockedOut($command->adminId)) {
            $this->twoFactorTokens->revokeFor(new AdminId($command->adminId));

            throw new TooManyTwoFactorAttempts;
        }

        try {
            $token = $this->verifyChallenge->handle($command);
        } catch (InvalidTwoFactorCode $exception) {
            $this->attempts->recordFailure($command->adminId);

            throw $exception;
        }

        $this->attempts->clear($command->adminId);

        return $token;
    }
}
