<?php

declare(strict_types=1);

use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\ThrottledVerifyTwoFactorChallengeHandler;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeHandler;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;

it('rejects a locked admin and revokes the limited token', function (): void {
    $admins = new class implements AdminRepositoryInterface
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

    $verifier = new class implements TwoFactorCodeVerifierInterface
    {
        public int $verifications = 0;

        public function verify(string $secret, string $code): bool
        {
            $this->verifications++;

            return true;
        }
    };

    $accessTokens = new class implements AccessTokenIssuerInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No admin token should be issued while locked out.');
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokensInterface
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

    $lockedOut = new class implements TwoFactorAttemptLimiterInterface
    {
        public function isLockedOut(string $adminId): bool
        {
            return true;
        }

        public function recordFailure(string $adminId): void {}

        public function clear(string $adminId): void {}
    };

    $handler = new ThrottledVerifyTwoFactorChallengeHandler(
        new VerifyTwoFactorChallengeHandler($admins, $verifier, $accessTokens, $twoFactorTokens, new class implements AuditTrailInterface
        {
            public function record(string $adminId, AuditedAction $action, string $ipAddress): void {}
        }, new class implements PasswordHasherInterface
        {
            public function hash(string $plainPassword): string
            {
                return 'hash-of-'.$plainPassword;
            }

            public function verify(string $plainPassword, string $passwordHash): bool
            {
                return false;
            }
        }),
        $lockedOut,
        $twoFactorTokens,
    );

    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    expect(fn () => $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '123456', '203.0.113.7')))
        ->toThrow(TooManyTwoFactorAttemptsException::class)
        ->and($verifier->verifications)->toBe(0)
        ->and($twoFactorTokens->revokedFor)->toBe([$adminId]);
});

it('records a failure on a wrong code', function (): void {
    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    $admins = new class($adminId) implements AdminRepositoryInterface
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

    $rejectsEveryCode = new class implements TwoFactorCodeVerifierInterface
    {
        public function verify(string $secret, string $code): bool
        {
            return false;
        }
    };

    $accessTokens = new class implements AccessTokenIssuerInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No admin token should be issued for a wrong code.');
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokensInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No limited token should be issued here.');
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $attempts = new class implements TwoFactorAttemptLimiterInterface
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
        new VerifyTwoFactorChallengeHandler($admins, $rejectsEveryCode, $accessTokens, $twoFactorTokens, new class implements AuditTrailInterface
        {
            public function record(string $adminId, AuditedAction $action, string $ipAddress): void {}
        }, new class implements PasswordHasherInterface
        {
            public function hash(string $plainPassword): string
            {
                return 'hash-of-'.$plainPassword;
            }

            public function verify(string $plainPassword, string $passwordHash): bool
            {
                return false;
            }
        }),
        $attempts,
        $twoFactorTokens,
    );

    expect(fn () => $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '000000', '203.0.113.7')))
        ->toThrow(InvalidTwoFactorCodeException::class)
        ->and($attempts->failuresFor)->toBe([$adminId]);
});

it('clears the count on a correct code', function (): void {
    $adminId = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

    $admins = new class($adminId) implements AdminRepositoryInterface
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

    $acceptsEveryCode = new class implements TwoFactorCodeVerifierInterface
    {
        public function verify(string $secret, string $code): bool
        {
            return true;
        }
    };

    $accessTokens = new class implements AccessTokenIssuerInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            return new IssuedToken('admin-token', new DateTimeImmutable('2026-11-03 18:00:00'));
        }
    };

    $twoFactorTokens = new class implements TwoFactorTokensInterface
    {
        public function issueFor(AdminId $adminId): IssuedToken
        {
            throw new LogicException('No limited token should be issued here.');
        }

        public function revokeFor(AdminId $adminId): void {}
    };

    $attempts = new class implements TwoFactorAttemptLimiterInterface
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
        new VerifyTwoFactorChallengeHandler($admins, $acceptsEveryCode, $accessTokens, $twoFactorTokens, new class implements AuditTrailInterface
        {
            public function record(string $adminId, AuditedAction $action, string $ipAddress): void {}
        }, new class implements PasswordHasherInterface
        {
            public function hash(string $plainPassword): string
            {
                return 'hash-of-'.$plainPassword;
            }

            public function verify(string $plainPassword, string $passwordHash): bool
            {
                return false;
            }
        }),
        $attempts,
        $twoFactorTokens,
    );

    $token = $handler->handle(new VerifyTwoFactorChallengeCommand($adminId, '123456', '203.0.113.7'));

    expect($token->token)->toBe('admin-token')
        ->and($attempts->clearedFor)->toBe([$adminId]);
});
