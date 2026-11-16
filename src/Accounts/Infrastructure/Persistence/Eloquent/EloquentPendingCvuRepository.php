<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuState;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuStatus;

final class EloquentPendingCvuRepository implements PendingCvuRepositoryInterface
{
    public function save(PendingCvu $pendingCvu): void
    {
        PendingCvuModel::query()->updateOrCreate(
            ['customer_id' => $pendingCvu->customerId()],
            [
                'status' => $pendingCvu->status()->value,
                'attempts' => $pendingCvu->attempts(),
                'last_attempt_at' => $pendingCvu->lastAttemptAt()->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function findByCustomer(string $customerId): ?PendingCvu
    {
        $model = PendingCvuModel::query()->find($customerId, ['customer_id', 'status', 'attempts', 'last_attempt_at']);

        if ($model === null) {
            return null;
        }

        return PendingCvu::restore(new PendingCvuState(
            customerId: $model->getAttribute('customer_id'),
            status: PendingCvuStatus::from($model->getAttribute('status')),
            attempts: (int) $model->getAttribute('attempts'),
            lastAttemptAt: new DateTimeImmutable($model->getAttribute('last_attempt_at')),
        ));
    }

    public function failedAmong(array $customerIds): array
    {
        return array_values(PendingCvuModel::query()
            ->whereIn('customer_id', $customerIds)
            ->where('status', PendingCvuStatus::Failed->value)
            ->pluck('customer_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all());
    }

    public function deleteForCustomer(string $customerId): void
    {
        PendingCvuModel::query()->where('customer_id', $customerId)->delete();
    }
}
