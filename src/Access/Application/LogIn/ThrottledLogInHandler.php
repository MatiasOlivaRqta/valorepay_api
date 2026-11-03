<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

use ValorePay\Access\Application\Contracts\LogInAttemptLimiterInterface;

final class ThrottledLogInHandler
{
    public function __construct(
        private readonly LogInHandler $logIn,
        private readonly LogInAttemptLimiterInterface $attempts,
    ) {}

    /**
     * @throws InvalidCredentialsException
     * @throws TooManyLogInAttemptsException
     */
    public function handle(LogInCommand $command): LogInResult
    {
        if ($this->attempts->isLockedOut($command->ipAddress)) {
            throw new TooManyLogInAttemptsException;
        }

        try {
            $token = $this->logIn->handle($command);
        } catch (InvalidCredentialsException $exception) {
            $this->attempts->recordFailure($command->ipAddress);

            throw $exception;
        }

        $this->attempts->clear($command->ipAddress);

        return $token;
    }
}
