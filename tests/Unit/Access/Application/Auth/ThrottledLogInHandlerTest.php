<?php

declare(strict_types=1);

use ValorePay\Access\Application\Auth\LogIn\IssuedToken;
use ValorePay\Access\Application\Auth\LogIn\LogInAttemptLimiter;
use ValorePay\Access\Application\Auth\LogIn\LogInCommand;
use ValorePay\Access\Application\Auth\LogIn\LogInHandler;
use ValorePay\Access\Application\Auth\LogIn\PasswordHasher;
use ValorePay\Access\Application\Auth\LogIn\ThrottledLogInHandler;
use ValorePay\Access\Application\Auth\LogIn\TooManyLogInAttempts;
use ValorePay\Access\Application\Auth\LogIn\TwoFactorTokens;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\Email;

it('does not run the log in while locked out', function (): void {
    $admins = new class implements AdminRepository
    {
        public function findByEmail(Email $email): ?Admin
        {
            return null;
        }

        public function findById(AdminId $id): ?Admin
        {
            return null;
        }

        public function save(Admin $admin): void {}
    };

    $hasher = new class implements PasswordHasher
    {
        public int $verifications = 0;

        public int $hashes = 0;

        public function verify(string $plainPassword, string $passwordHash): bool
        {
            $this->verifications++;

            return false;
        }

        public function hash(string $plainPassword): string
        {
            $this->hashes++;

            return 'hashed:'.$plainPassword;
        }
    };

    $tokens = new class implements TwoFactorTokens
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No token should be issued while locked out.');
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $lockedOut = new class implements LogInAttemptLimiter
    {
        public function isLockedOut(string $ipAddress): bool
        {
            return true;
        }

        public function recordFailure(string $ipAddress): void {}

        public function clear(string $ipAddress): void {}
    };

    $handler = new ThrottledLogInHandler(new LogInHandler($admins, $hasher, $tokens), $lockedOut);

    expect(fn () => $handler->handle(new LogInCommand('admin@valorepay.test', 'any-password', '203.0.113.7')))
        ->toThrow(TooManyLogInAttempts::class)
        ->and($hasher->verifications)->toBe(0)
        ->and($hasher->hashes)->toBe(0);
});
