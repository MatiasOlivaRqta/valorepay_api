<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\VerifyTwoFactorChallenge;

use ValorePay\Access\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;

final class ThrottledVerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly VerifyTwoFactorChallengeHandler $verifyChallenge,
        private readonly TwoFactorAttemptLimiterInterface $attempts,
        private readonly TwoFactorTokensInterface $twoFactorTokens,
    ) {}

    /**
     * @throws AdminNotFoundException
     * @throws TwoFactorNotEnabledException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     */
    public function handle(VerifyTwoFactorChallengeCommand $command): IssuedToken
    {
        if ($this->attempts->isLockedOut($command->adminId)) {
            $this->twoFactorTokens->revokeFor(new AdminId($command->adminId));

            throw new TooManyTwoFactorAttemptsException;
        }

        try {
            $token = $this->verifyChallenge->handle($command);
        } catch (InvalidTwoFactorCodeException $exception) {
            $this->attempts->recordFailure($command->adminId);

            throw $exception;
        }

        $this->attempts->clear($command->adminId);

        return $token;
    }
}
