<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface KycWebhookEventsInterface
{
    public function record(KycWebhookEvent $event): bool;
}
