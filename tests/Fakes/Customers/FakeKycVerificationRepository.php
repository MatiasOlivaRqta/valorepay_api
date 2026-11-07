<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationId;
use ValorePay\Customers\Domain\KycVerification\KycVerificationRepositoryInterface;

final class FakeKycVerificationRepository implements KycVerificationRepositoryInterface
{
    public const NEXT_ID = '7a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d';

    /** @var list<KycVerification> */
    public array $saved = [];

    /** @var list<array{sessionId: string, inTransaction: bool}> */
    public array $lockedLoads = [];

    public ?FakeTransactionManager $transactions = null;

    public function nextId(): KycVerificationId
    {
        return new KycVerificationId(self::NEXT_ID);
    }

    public function save(KycVerification $verification): void
    {
        foreach ($this->saved as $index => $savedVerification) {
            if ($savedVerification->sessionId() === $verification->sessionId()) {
                $this->saved[$index] = $verification;

                return;
            }
        }

        $this->saved[] = $verification;
    }

    public function findBySessionIdForUpdate(string $sessionId): ?KycVerification
    {
        $this->lockedLoads[] = ['sessionId' => $sessionId, 'inTransaction' => $this->transactions?->inTransaction ?? false];

        foreach ($this->saved as $verification) {
            if ($verification->sessionId() === $sessionId) {
                return $verification;
            }
        }

        return null;
    }
}
