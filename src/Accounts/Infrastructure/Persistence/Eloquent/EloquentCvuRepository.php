<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuFilters;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\CvuState;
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
            'deactivated_with_customer' => $cvu->isDeactivatedWithCustomer(),
            'deactivated_at' => $cvu->closedAt(),
            'created_at' => $now,
            'updated_at' => $now,
        ], ['id'], ['customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'deactivated_with_customer', 'deactivated_at', 'updated_at']);
    }

    public function findForCustomer(string $customerId, CvuId $id): ?Cvu
    {
        $row = DB::table('cvus')
            ->where('id', $id->value)
            ->where('customer_id', $customerId)
            ->first(['id', 'customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'deactivated_with_customer', 'created_at', 'deactivated_at']);

        if ($row === null) {
            return null;
        }

        return Cvu::restore(new CvuState(
            id: new CvuId($row->id),
            customerId: $row->customer_id,
            provider: Provider::from($row->provider),
            number: new CvuNumber($row->cvu),
            alias: $row->alias === null ? null : new Alias($row->alias),
            balanceInCents: (int) $row->balance,
            active: (bool) $row->active,
            deactivatedWithCustomer: (bool) $row->deactivated_with_customer,
            createdAt: $row->created_at === null ? null : new DateTimeImmutable($row->created_at),
            closedAt: $row->deactivated_at === null ? null : new DateTimeImmutable($row->deactivated_at),
        ));
    }

    public function existsForCustomer(string $customerId): bool
    {
        return DB::table('cvus')->where('customer_id', $customerId)->exists();
    }

    /**
     * @param  list<string>  $cvuIds
     * @return array<string, string>
     */
    public function numbersByIds(array $cvuIds): array
    {
        return DB::table('cvus')->whereIn('id', $cvuIds)->pluck('cvu', 'id')->all();
    }

    /** @return list<Cvu> */
    public function findOpenForCustomer(string $customerId): array
    {
        return array_values(DB::table('cvus')
            ->where('customer_id', $customerId)
            ->whereNull('deactivated_at')
            ->get(['id', 'customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'deactivated_with_customer', 'created_at', 'deactivated_at'])
            ->map(fn (stdClass $row): Cvu => Cvu::restore(new CvuState(
                id: new CvuId($row->id),
                customerId: $row->customer_id,
                provider: Provider::from($row->provider),
                number: new CvuNumber($row->cvu),
                alias: $row->alias === null ? null : new Alias($row->alias),
                balanceInCents: (int) $row->balance,
                active: (bool) $row->active,
                deactivatedWithCustomer: (bool) $row->deactivated_with_customer,
                createdAt: $row->created_at === null ? null : new DateTimeImmutable($row->created_at),
                closedAt: null,
            )))->all());
    }

    /** @return list<Cvu> */
    public function findDeactivatedWithCustomer(string $customerId): array
    {
        return array_values(DB::table('cvus')
            ->where('customer_id', $customerId)
            ->where('deactivated_with_customer', true)
            ->get(['id', 'customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'deactivated_with_customer', 'created_at', 'deactivated_at'])
            ->map(fn (stdClass $row): Cvu => Cvu::restore(new CvuState(
                id: new CvuId($row->id),
                customerId: $row->customer_id,
                provider: Provider::from($row->provider),
                number: new CvuNumber($row->cvu),
                alias: $row->alias === null ? null : new Alias($row->alias),
                balanceInCents: (int) $row->balance,
                active: (bool) $row->active,
                deactivatedWithCustomer: (bool) $row->deactivated_with_customer,
                createdAt: $row->created_at === null ? null : new DateTimeImmutable($row->created_at),
                closedAt: $row->deactivated_at === null ? null : new DateTimeImmutable($row->deactivated_at),
            )))->all());
    }

    public function paginateForCustomer(CvuFilters $filters, int $page, int $perPage): CvuPage
    {
        $query = DB::table('cvus')->where('customer_id', $filters->customerId);

        if ($filters->search !== null) {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters->search).'%';
            $query->whereRaw('(cvu ILIKE ? OR alias ILIKE ?)', [$pattern, $pattern]);
        }

        if ($filters->active !== null) {
            $query->where('active', $filters->active);
        }

        $cvus = $query
            ->orderByDesc('created_at')
            ->paginate($perPage, ['id', 'customer_id', 'provider', 'cvu', 'alias', 'balance', 'active', 'deactivated_with_customer', 'created_at', 'deactivated_at'], 'page', $page);

        return new CvuPage(
            array_values($cvus->getCollection()->map(
                fn (stdClass $row): Cvu => Cvu::restore(new CvuState(
                    id: new CvuId($row->id),
                    customerId: $row->customer_id,
                    provider: Provider::from($row->provider),
                    number: new CvuNumber($row->cvu),
                    alias: $row->alias === null ? null : new Alias($row->alias),
                    balanceInCents: (int) $row->balance,
                    active: (bool) $row->active,
                    deactivatedWithCustomer: (bool) $row->deactivated_with_customer,
                    createdAt: $row->created_at === null ? null : new DateTimeImmutable($row->created_at),
                    closedAt: $row->deactivated_at === null ? null : new DateTimeImmutable($row->deactivated_at),
                )),
            )->all()),
            $cvus->currentPage(),
            $cvus->perPage(),
            $cvus->total(),
            $cvus->lastPage(),
        );
    }
}
