<?php

declare(strict_types=1);

use ValorePay\Access\Application\Auth\LogIn\AccessTokenIssuer;
use ValorePay\Access\Application\Auth\LogIn\InvalidCredentials;
use ValorePay\Access\Application\Auth\LogIn\IssuedToken;
use ValorePay\Access\Application\Auth\LogIn\LogInCommand;
use ValorePay\Access\Application\Auth\LogIn\LogInHandler;
use ValorePay\Access\Application\Auth\LogIn\PasswordHasher;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\Email;

beforeEach(function (): void {
    $admin = new Admin(
        new AdminId('0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b'),
        new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
        'hashed:correct-password',
    );

    $admins = new class(['admin@valorepay.test' => $admin]) implements AdminRepository
    {
        /** @param array<string, Admin> $adminsByEmail */
        public function __construct(private readonly array $adminsByEmail) {}

        public function findByEmail(Email $email): ?Admin
        {
            return $this->adminsByEmail[$email->value] ?? null;
        }

        public function findById(AdminId $id): ?Admin
        {
            return null;
        }

        public function save(Admin $admin): void {}
    };

    $hasher = new class implements PasswordHasher
    {
        public function verify(string $plainPassword, string $passwordHash): bool
        {
            return $passwordHash === 'hashed:'.$plainPassword;
        }

        public function hash(string $plainPassword): string
        {
            return 'hashed:'.$plainPassword;
        }
    };

    $tokens = new class implements AccessTokenIssuer
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            return new IssuedToken('token-for-'.$adminId->value, new DateTimeImmutable('2026-10-27 13:00:00'));
        }
    };

    $this->admins = $admins;
    $this->tokens = $tokens;
    $this->handler = new LogInHandler($admins, $hasher, $tokens);
});

it('issues a token when the password matches', function (): void {
    $issuedToken = $this->handler->handle(new LogInCommand('admin@valorepay.test', 'correct-password', '203.0.113.7'));

    expect($issuedToken->token)->toBe('token-for-0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b');
});

it('throws InvalidCredentials for an unknown email', function (): void {
    $this->handler->handle(new LogInCommand('unknown@valorepay.test', 'correct-password', '203.0.113.7'));
})->throws(InvalidCredentials::class);

it('throws InvalidCredentials for a wrong password', function (): void {
    $this->handler->handle(new LogInCommand('admin@valorepay.test', 'wrong-password', '203.0.113.7'));
})->throws(InvalidCredentials::class);

it('hashes the password and verifies nothing when the email is unknown', function (): void {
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
    $handler = new LogInHandler($this->admins, $hasher, $this->tokens);

    expect(fn () => $handler->handle(new LogInCommand('unknown@valorepay.test', 'any-password', '203.0.113.7')))
        ->toThrow(InvalidCredentials::class)
        ->and($hasher->hashes)->toBe(1)
        ->and($hasher->verifications)->toBe(0);
});

it('rejects an unknown email even if the password matches the hash', function (): void {
    $hasher = new class implements PasswordHasher
    {
        public function verify(string $plainPassword, string $passwordHash): bool
        {
            return true;
        }

        public function hash(string $plainPassword): string
        {
            return 'hashed:'.$plainPassword;
        }
    };
    $handler = new LogInHandler($this->admins, $hasher, $this->tokens);

    $handler->handle(new LogInCommand('unknown@valorepay.test', 'any-password', '203.0.113.7'));
})->throws(InvalidCredentials::class);
