<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\KycWebhookEvent;
use ValorePay\Customers\Application\Contracts\KycWebhookEventsInterface;

final class FakeKycWebhookEvents implements KycWebhookEventsInterface
{
    /** @var list<KycWebhookEvent> */
    public array $recorded = [];

    public function record(KycWebhookEvent $event): bool
    {
        foreach ($this->recorded as $recordedEvent) {
            if ($recordedEvent->eventId === $event->eventId) {
                return false;
            }
        }

        $this->recorded[] = $event;

        return true;
    }
}
