<?php

declare(strict_types=1);

use ValorePay\Access\Application\ConfirmTwoFactorCode\ConfirmTwoFactorCodeCommand;
use ValorePay\Access\Application\ConfirmTwoFactorCode\ConfirmTwoFactorCodeHandler;
use ValorePay\Access\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;

const CONFIRMING_ADMIN_ID = '0b7c2a1e-5d4f-4a8b-9c3e-1f2a3b4c5d6e';

function linkedAdmins(): AdminRepositoryInterface
{
    return new class implements AdminRepositoryInterface
    {
        public function findByEmail(Email $email): ?Admin
        {
            return null;
        }

        public function findById(AdminId $id): ?Admin
        {
            return new Admin(
                new AdminId(CONFIRMING_ADMIN_ID),
                new AdminProfile('Demo Admin', new Email('admin@valorepay.test')),
                'password-hash',
                linkedTwoFactorSecret: 'LINKEDSECRET',
            );
        }

        public function save(Admin $admin): void {}
    };
}

function codeVerifier(bool $accepts): TwoFactorCodeVerifierInterface
{
    return new class($accepts) implements TwoFactorCodeVerifierInterface
    {
        /** @var list<array{secret: string, code: string}> */
        public array $verified = [];

        public function __construct(private readonly bool $accepts) {}

        public function verify(string $secret, string $code): bool
        {
            $this->verified[] = ['secret' => $secret, 'code' => $code];

            return $this->accepts;
        }
    };
}

function attemptLimiter(bool $lockedOut = false): TwoFactorAttemptLimiterInterface
{
    return new class($lockedOut) implements TwoFactorAttemptLimiterInterface
    {
        /** @var list<string> */
        public array $failuresFor = [];

        /** @var list<string> */
        public array $clearedFor = [];

        public function __construct(private readonly bool $lockedOut) {}

        public function isLockedOut(string $adminId): bool
        {
            return $this->lockedOut;
        }

        public function recordFailure(string $adminId): void
        {
            $this->failuresFor[] = $adminId;
        }

        public function clear(string $adminId): void
        {
            $this->clearedFor[] = $adminId;
        }
    };
}

it('confirms a valid code with the admin secret and clears the failed attempts', function (): void {
    $verifier = codeVerifier(accepts: true);
    $attempts = attemptLimiter();

    (new ConfirmTwoFactorCodeHandler(linkedAdmins(), $verifier, $attempts))
        ->handle(new ConfirmTwoFactorCodeCommand(CONFIRMING_ADMIN_ID, '123456'));

    expect($verifier->verified)->toBe([['secret' => 'LINKEDSECRET', 'code' => '123456']])
        ->and($attempts->clearedFor)->toBe([CONFIRMING_ADMIN_ID])
        ->and($attempts->failuresFor)->toBe([]);
});

it('records a failure for an invalid code', function (): void {
    $attempts = attemptLimiter();

    expect(fn () => (new ConfirmTwoFactorCodeHandler(linkedAdmins(), codeVerifier(accepts: false), $attempts))
        ->handle(new ConfirmTwoFactorCodeCommand(CONFIRMING_ADMIN_ID, '000000')))
        ->toThrow(InvalidTwoFactorCodeException::class)
        ->and($attempts->failuresFor)->toBe([CONFIRMING_ADMIN_ID])
        ->and($attempts->clearedFor)->toBe([]);
});

it('rejects a locked out admin without checking the code', function (): void {
    $verifier = codeVerifier(accepts: true);

    expect(fn () => (new ConfirmTwoFactorCodeHandler(linkedAdmins(), $verifier, attemptLimiter(lockedOut: true)))
        ->handle(new ConfirmTwoFactorCodeCommand(CONFIRMING_ADMIN_ID, '123456')))
        ->toThrow(TooManyTwoFactorAttemptsException::class)
        ->and($verifier->verified)->toBe([]);
});
