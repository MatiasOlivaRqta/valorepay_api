<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Str;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\KycVerification\KycDecision;
use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationId;
use ValorePay\Customers\Domain\KycVerification\KycVerificationRepositoryInterface;

final class EloquentKycVerificationRepository implements KycVerificationRepositoryInterface
{
    public function nextId(): KycVerificationId
    {
        return new KycVerificationId((string) Str::uuid());
    }

    public function save(KycVerification $verification): void
    {
        $decision = $verification->decision();
        $existingId = KycVerificationModel::query()
            ->where('session_id', $verification->sessionId())
            ->value('id');

        KycVerificationModel::query()->updateOrCreate(
            ['session_id' => $verification->sessionId()],
            [
                'id' => $existingId ?? $verification->id()->value,
                'provider' => $verification->provider(),
                'customer_id' => $verification->customerId()->value,
                'status' => $decision->status,
                'decision_code' => $decision->code,
                'reason' => $decision->reason,
                'decision_at' => $verification->decisionAt(),
            ],
        );
    }

    public function findBySessionIdForUpdate(string $sessionId): ?KycVerification
    {
        $model = KycVerificationModel::query()
            ->where('session_id', $sessionId)
            ->lockForUpdate()
            ->first();

        if ($model === null) {
            return null;
        }

        return new KycVerification(
            new KycVerificationId($model->id),
            new CustomerId($model->customer_id),
            $model->provider,
            $model->session_id,
            new KycDecision($model->status, $model->decision_code, $model->reason),
            $model->decision_at?->toDateTimeImmutable(),
        );
    }
}
