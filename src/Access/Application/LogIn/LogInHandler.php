<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;

final class LogInHandler
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly PasswordHasherInterface $hasher,
        private readonly TwoFactorTokensInterface $twoFactorTokens,
    ) {}

    /** @throws InvalidCredentialsException */
    public function handle(LogInCommand $command): LogInResult
    {
        $admin = $this->admins->findByEmail(new Email($command->email));

        if ($admin === null) {
            $this->hasher->hash($command->password);

            throw new InvalidCredentialsException;
        }

        $passwordIsValid = $this->hasher->verify(
            $command->password,
            $admin->passwordHash(),
        );

        if (! $passwordIsValid) {
            throw new InvalidCredentialsException;
        }

        return new LogInResult(
            $admin->isTwoFactorEnabled() ? TwoFactorStep::Challenge : TwoFactorStep::Setup,
            $this->twoFactorTokens->issueFor($admin->id()),
        );
    }
}
