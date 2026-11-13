<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class EloquentCvuRepository implements CvuRepositoryInterface
{
    public function save(Cvu $cvu): void
    {
        $now = now();

        DB::table('cvus')->upsert([
            'id' => $cvu->id()->value,
            'customer_id' => $cvu->customerId(),
            'provider' => $cvu->provider()->value,
            'cvu' => $cvu->number()->value,
            'alias' => $cvu->alias()?->value,
            'balance' => $cvu->balanceInCents(),
            'active' => $cvu->isActive(),
            'created_at' => $now,
            'updated_at' => $now,
        ], ['id'], ['customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'updated_at']);
    }

    public function existsForCustomer(string $customerId): bool
    {
        return DB::table('cvus')->where('customer_id', $customerId)->exists();
    }
}
