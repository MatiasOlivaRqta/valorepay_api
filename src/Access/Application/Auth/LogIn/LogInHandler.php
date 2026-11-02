<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\Email;

final class LogInHandler
{
    public function __construct(
        private readonly AdminRepository $admins,
        private readonly PasswordHasher $hasher,
        private readonly TwoFactorTokens $twoFactorTokens,
    ) {}

    /** @throws InvalidCredentials */
    public function handle(LogInCommand $command): LogInResult
    {
        $admin = $this->admins->findByEmail(new Email($command->email));

        if ($admin === null) {
            $this->hasher->hash($command->password);

            throw new InvalidCredentials;
        }

        $passwordIsValid = $this->hasher->verify(
            $command->password,
            $admin->passwordHash(),
        );

        if (! $passwordIsValid) {
            throw new InvalidCredentials;
        }

        return new LogInResult(
            $admin->isTwoFactorEnabled() ? TwoFactorStep::Challenge : TwoFactorStep::Setup,
            $this->twoFactorTokens->issueFor($admin->id()),
        );
    }
}
