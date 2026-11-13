<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\Provider;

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

    public function paginateForCustomer(string $customerId, int $page, int $perPage): CvuPage
    {
        $cvus = DB::table('cvus')
            ->where('customer_id', $customerId)
            ->orderByDesc('created_at')
            ->paginate($perPage, ['id', 'customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'created_at'], 'page', $page);

        return new CvuPage(
            array_values($cvus->getCollection()->map(
                fn (stdClass $row): Cvu => Cvu::restore(
                    new CvuId($row->id),
                    $row->customer_id,
                    Provider::from($row->provider),
                    new CvuNumber($row->cvu),
                    $row->alias === null ? null : new Alias($row->alias),
                    (int) $row->balance,
                    (bool) $row->active,
                    $row->created_at === null ? null : new DateTimeImmutable($row->created_at),
                ),
            )->all()),
            $cvus->currentPage(),
            $cvus->perPage(),
            $cvus->total(),
            $cvus->lastPage(),
        );
    }
}
