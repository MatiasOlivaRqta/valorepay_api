<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

final class ThrottledLogInHandler
{
    public function __construct(
        private readonly LogInHandler $logIn,
        private readonly LogInAttemptLimiter $attempts,
    ) {}

    /**
     * @throws InvalidCredentials
     * @throws TooManyLogInAttempts
     */
    public function handle(LogInCommand $command): IssuedToken
    {
        if ($this->attempts->isLockedOut($command->ipAddress)) {
            throw new TooManyLogInAttempts;
        }

        try {
            $token = $this->logIn->handle($command);
        } catch (InvalidCredentials $exception) {
            $this->attempts->recordFailure($command->ipAddress);

            throw $exception;
        }

        $this->attempts->clear($command->ipAddress);

        return $token;
    }
}
