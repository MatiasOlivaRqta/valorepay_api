<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\KycVerification;

interface KycVerificationRepositoryInterface
{
    public function nextId(): KycVerificationId;

    public function save(KycVerification $verification): void;

    public function findBySessionIdForUpdate(string $sessionId): ?KycVerification;
}
