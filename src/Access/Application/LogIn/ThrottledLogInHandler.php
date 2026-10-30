<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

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
        if ($this->attempts->isLockedOut($command->email, $command->ipAddress)) {
            throw new TooManyLogInAttempts;
        }

        try {
            $token = $this->logIn->handle($command);
        } catch (InvalidCredentials $exception) {
            $this->attempts->recordFailure($command->email, $command->ipAddress);

            throw $exception;
        }

        $this->attempts->clear($command->email, $command->ipAddress);

        return $token;
    }
}
