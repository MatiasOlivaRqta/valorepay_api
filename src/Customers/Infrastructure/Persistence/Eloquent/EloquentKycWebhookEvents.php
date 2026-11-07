<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Customers\Application\Contracts\KycWebhookEvent;
use ValorePay\Customers\Application\Contracts\KycWebhookEventsInterface;

final class EloquentKycWebhookEvents implements KycWebhookEventsInterface
{
    public function record(KycWebhookEvent $event): bool
    {
        $inserted = DB::table('kyc_webhooks_events')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'kyc_verif_id' => $event->kycVerificationId,
            'type' => $event->type,
            'event_name' => $event->eventName,
            'event_id' => $event->eventId,
            'status' => $event->status,
        ]);

        return $inserted === 1;
    }
}
