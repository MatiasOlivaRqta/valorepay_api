<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\KycVerification;

use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\CustomerId;

final readonly class KycVerification
{
    public const PROVIDER = 'didit';

    public const NOT_STARTED = 'Not Started';

    public function __construct(
        private KycVerificationId $id,
        private CustomerId $customerId,
        private string $provider,
        private string $sessionId,
        private KycDecision $decision,
        private ?DateTimeImmutable $decisionAt,
    ) {}

    public static function start(KycVerificationId $id, CustomerId $customerId, string $sessionId): self
    {
        return new self(
            $id,
            $customerId,
            self::PROVIDER,
            $sessionId,
            new KycDecision(self::NOT_STARTED, null, null),
            null,
        );
    }

    public function recordStatus(KycDecision $decision, DateTimeImmutable $receivedAt): self
    {
        return new self(
            $this->id,
            $this->customerId,
            $this->provider,
            $this->sessionId,
            $decision,
            $receivedAt,
        );
    }

    public function id(): KycVerificationId
    {
        return $this->id;
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function sessionId(): string
    {
        return $this->sessionId;
    }

    public function decision(): KycDecision
    {
        return $this->decision;
    }

    public function decisionAt(): ?DateTimeImmutable
    {
        return $this->decisionAt;
    }
}
