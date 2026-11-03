<?php

declare(strict_types=1);

use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\LogIn\InvalidCredentialsException;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Application\LogIn\LogInCommand;
use ValorePay\Access\Application\LogIn\LogInHandler;
use ValorePay\Access\Application\LogIn\TwoFactorStep;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;

beforeEach(function (): void {
    $admin = new Admin(
        new AdminId('0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b'),
        new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
        'hashed:correct-password',
    );
    $adminWithTwoFactor = new Admin(
        new AdminId('0199f1d2-7d4b-7c5f-8b3a-4e6d9f2a5b7c'),
        new AdminProfile('Secure Admin', new Email('secure@valorepay.test')),
        'hashed:correct-password',
        linkedTwoFactorSecret: 'JBSWY3DPEHPK3PXP',
    );

    $admins = new class(['admin@valorepay.test' => $admin, 'secure@valorepay.test' => $adminWithTwoFactor]) implements AdminRepositoryInterface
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

    $hasher = new class implements PasswordHasherInterface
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

    $tokens = new class implements TwoFactorTokensInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            return new IssuedToken('two-factor-token-for-'.$adminId->value, new DateTimeImmutable('2026-10-27 12:10:00'));
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $this->admins = $admins;
    $this->tokens = $tokens;
    $this->auditTrail = new class implements AuditTrailInterface
    {
        public function record(string $adminId, AuditedAction $action, string $ipAddress): void {}
    };
    $this->handler = new LogInHandler($admins, $hasher, $tokens, $this->auditTrail);
});

it('returns the setup step and a limited token for an admin without two-factor', function (): void {
    $result = $this->handler->handle(new LogInCommand('admin@valorepay.test', 'correct-password', '203.0.113.7'));

    expect($result->step)->toBe(TwoFactorStep::Setup)
        ->and($result->token->token)->toBe('two-factor-token-for-0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b');
});

it('returns the challenge step and a limited token for an admin with two-factor', function (): void {
    $result = $this->handler->handle(new LogInCommand('secure@valorepay.test', 'correct-password', '203.0.113.7'));

    expect($result->step)->toBe(TwoFactorStep::Challenge)
        ->and($result->token->token)->toBe('two-factor-token-for-0199f1d2-7d4b-7c5f-8b3a-4e6d9f2a5b7c');
});

it('throws InvalidCredentials for an unknown email', function (): void {
    $this->handler->handle(new LogInCommand('unknown@valorepay.test', 'correct-password', '203.0.113.7'));
})->throws(InvalidCredentialsException::class);

it('throws InvalidCredentials for a wrong password', function (): void {
    $this->handler->handle(new LogInCommand('admin@valorepay.test', 'wrong-password', '203.0.113.7'));
})->throws(InvalidCredentialsException::class);

it('hashes the password and verifies nothing when the email is unknown', function (): void {
    $hasher = new class implements PasswordHasherInterface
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
    $handler = new LogInHandler($this->admins, $hasher, $this->tokens, $this->auditTrail);

    expect(fn () => $handler->handle(new LogInCommand('unknown@valorepay.test', 'any-password', '203.0.113.7')))
        ->toThrow(InvalidCredentialsException::class)
        ->and($hasher->hashes)->toBe(1)
        ->and($hasher->verifications)->toBe(0);
});

it('rejects an unknown email even if the password matches the hash', function (): void {
    $hasher = new class implements PasswordHasherInterface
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
    $handler = new LogInHandler($this->admins, $hasher, $this->tokens, $this->auditTrail);

    $handler->handle(new LogInCommand('unknown@valorepay.test', 'any-password', '203.0.113.7'));
})->throws(InvalidCredentialsException::class);
