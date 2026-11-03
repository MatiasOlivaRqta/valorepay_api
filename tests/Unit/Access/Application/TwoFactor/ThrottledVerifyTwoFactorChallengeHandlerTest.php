<?php

declare(strict_types=1);

use ValorePay\Access\Application\Auth\LogIn\AccessTokenIssuer;
use ValorePay\Access\Application\Auth\LogIn\IssuedToken;
use ValorePay\Access\Application\Auth\LogIn\TwoFactorTokens;
use ValorePay\Access\Application\TwoFactor\InvalidTwoFactorCode;
use ValorePay\Access\Application\TwoFactor\TwoFactorCodeVerifier;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\ThrottledVerifyTwoFactorChallengeHandler;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TooManyTwoFactorAttempts;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TwoFactorAttemptLimiter;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeHandler;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\Email;

it('rejects a locked admin and revokes the limited token', function (): void {
    $admins = new class implements AdminRepository
    {
        public function findByEmail(Email $email): ?Admin
        {
            return null;
        }

        public function findById(AdminId $id): ?Admin
        {
            throw new LogicException('The admin should not be loaded while locked out.');
        }

        public function save(Admin $admin): void {}
    };

    $verifier = new class implements TwoFactorCodeVerifier
    {
        public int $verifications = 0;

        public function verify(string $secret, string $code): bool
        {
            $this->verifications++;

            return true;
        }
    };

    $accessTokens = new class implements AccessTokenIssuer
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No admin token should be issued while locked out.');
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokens
    {
        /** @var list<string> */
        public array $revokedFor = [];

        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No limited token should be issued here.');
        }

        public function revokeFor(AdminId $adminId): void
        {
            $this->revokedFor[] = $adminId->value;
        }
    };

    $lockedOut = new class implements TwoFactorAttemptLimiter
    {
        public function isLockedOut(string $adminId): bool
        {
            return true;
        }

        public function recordFailure(string $adminId): void {}

        public function clear(string $adminId): void {}
    };

    $handler = new ThrottledVerifyTwoFactorChallengeHandler(
        new VerifyTwoFactorChallengeHandler($admins, $verifier, $accessTokens, $twoFactorTokens),
        $lockedOut,
        $twoFactorTokens,
    );

    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    expect(fn () => $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '123456')))
        ->toThrow(TooManyTwoFactorAttempts::class)
        ->and($verifier->verifications)->toBe(0)
        ->and($twoFactorTokens->revokedFor)->toBe([$adminId]);
});

it('records a failure on a wrong code', function (): void {
    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    $admins = new class($adminId) implements AdminRepository
    {
        public function __construct(private readonly string $adminId) {}

        public function findByEmail(Email $email): ?Admin
        {
            return null;
        }

        public function findById(AdminId $id): ?Admin
        {
            return new Admin(
                new AdminId($this->adminId),
                new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
                'password-hash',
                linkedTwoFactorSecret: 'LINKEDSECRET',
            );
        }

        public function save(Admin $admin): void {}
    };

    $rejectsEveryCode = new class implements TwoFactorCodeVerifier
    {
        public function verify(string $secret, string $code): bool
        {
            return false;
        }
    };

    $accessTokens = new class implements AccessTokenIssuer
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No admin token should be issued for a wrong code.');
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokens
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No limited token should be issued here.');
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $attempts = new class implements TwoFactorAttemptLimiter
    {
        /** @var list<string> */
        public array $failuresFor = [];

        public function isLockedOut(string $adminId): bool
        {
            return false;
        }

        public function recordFailure(string $adminId): void
        {
            $this->failuresFor[] = $adminId;
        }

        public function clear(string $adminId): void {}
    };

    $handler = new ThrottledVerifyTwoFactorChallengeHandler(
        new VerifyTwoFactorChallengeHandler($admins, $rejectsEveryCode, $accessTokens, $twoFactorTokens),
        $attempts,
        $twoFactorTokens,
    );

    expect(fn () => $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '000000')))
        ->toThrow(InvalidTwoFactorCode::class)
        ->and($attempts->failuresFor)->toBe([$adminId]);
});

it('clears the count on a correct code', function (): void {
    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    $admins = new class($adminId) implements AdminRepository
    {
        public function __construct(private readonly string $adminId) {}

        public function findByEmail(Email $email): ?Admin
        {
            return null;
        }

        public function findById(AdminId $id): ?Admin
        {
            return new Admin(
                new AdminId($this->adminId),
                new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
                'password-hash',
                linkedTwoFactorSecret: 'LINKEDSECRET',
            );
        }

        public function save(Admin $admin): void {}
    };

    $acceptsEveryCode = new class implements TwoFactorCodeVerifier
    {
        public function verify(string $secret, string $code): bool
        {
            return true;
        }
    };

    $accessTokens = new class implements AccessTokenIssuer
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            return new IssuedToken('admin-token', new DateTimeImmutable('2026-11-03 18:00:00'));
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokens
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No limited token should be issued here.');
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $attempts = new class implements TwoFactorAttemptLimiter
    {
        /** @var list<string> */
        public array $clearedFor = [];

        public function isLockedOut(string $adminId): bool
        {
            return false;
        }

        public function recordFailure(string $adminId): void {}

        public function clear(string $adminId): void
        {
            $this->clearedFor[] = $adminId;
        }
    };

    $handler = new ThrottledVerifyTwoFactorChallengeHandler(
        new VerifyTwoFactorChallengeHandler($admins, $acceptsEveryCode, $accessTokens, $twoFactorTokens),
        $attempts,
        $twoFactorTokens,
    );

    $token = $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '123456'));

    expect($token->token)->toBe('admin-token')
        ->and($attempts->clearedFor)->toBe([$adminId]);
});
