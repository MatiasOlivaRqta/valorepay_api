<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ProcessKycWebhook;

use DateTimeImmutable;
use ValorePay\Customers\Domain\KycVerification\KycDecision;

final readonly class ProcessKycWebhookCommand
{
    public function __construct(
        public string $eventId,
        public string $sessionId,
        public string $type,
        public KycDecision $decision,
        public bool $approved,
        public DateTimeImmutable $receivedAt,
        public string $ipAddress,
    ) {}
}
