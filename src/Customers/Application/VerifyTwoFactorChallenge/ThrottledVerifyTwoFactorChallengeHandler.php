<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerifyTwoFactorChallenge;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\CustomerId;

final class ThrottledVerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly VerifyTwoFactorChallengeHandler $verifyChallenge,
        private readonly TwoFactorAttemptLimiterInterface $attempts,
        private readonly ClientTokensInterface $tokens,
    ) {}

    public function handle(VerifyTwoFactorChallengeCommand $command): string
    {
        if ($this->attempts->isLockedOut($command->customerId)) {
            $this->tokens->revokeTwoFactorTokens(new CustomerId($command->customerId));

            throw new TooManyTwoFactorAttemptsException;
        }

        try {
            $token = $this->verifyChallenge->handle($command);
        } catch (InvalidTwoFactorCodeException $exception) {
            $this->attempts->recordFailure($command->customerId);

            throw $exception;
        }

        $this->attempts->clear($command->customerId);

        return $token;
    }
}
