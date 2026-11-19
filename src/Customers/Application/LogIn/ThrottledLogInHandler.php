<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogIn;

use ValorePay\Customers\Application\Contracts\LogInAttemptLimiterInterface;

final class ThrottledLogInHandler
{
    public function __construct(
        private readonly LogInHandler $logIn,
        private readonly LogInAttemptLimiterInterface $attempts,
    ) {}

    public function handle(LogInCommand $command): LogInResult
    {
        if ($this->attempts->isLockedOut($command->email, $command->ipAddress)) {
            throw new TooManyLogInAttemptsException;
        }

        try {
            $result = $this->logIn->handle($command);
        } catch (InvalidCredentialsException $exception) {
            $this->attempts->recordFailure($command->email, $command->ipAddress);

            throw $exception;
        }

        $this->attempts->clear($command->email, $command->ipAddress);

        return $result;
    }
}
