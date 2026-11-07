<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

final readonly class KycWebhookEvent
{
    public function __construct(
        public string $kycVerificationId,
        public string $type,
        public string $eventName,
        public string $eventId,
        public string $status,
    ) {}
}
