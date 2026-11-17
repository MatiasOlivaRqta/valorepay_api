<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeFilters;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePage;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

final class EloquentFeeRepository implements FeeRepositoryInterface
{
    public function nextId(): FeeId
    {
        return new FeeId((string) Str::uuid7());
    }

    public function save(Fee $fee): void
    {
        $model = FeeModel::query()->findOrNew($fee->id()->value);
        $model->fill([
            'customer_id' => $fee->customerId(),
            'cvu_id' => $fee->cvuId(),
            'type' => $fee->terms()->type,
            'method' => $fee->terms()->method,
            'fee_percentage' => $fee->terms()->percentage->basisPoints,
            'fee_fix' => $fee->terms()->fixedFee->cents,
            'active' => $fee->isActive(),
            'deactivated_with_customer' => $fee->isDeactivatedWithCustomer(),
            'requested_by' => $fee->requestedBy(),
        ]);
        $model->id = $fee->id()->value;

        try {
            DB::transaction(function () use ($model): void {
                $model->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw new ActiveFeeAlreadyExistsException(previous: $exception);
        }
    }

    public function findById(FeeId $id): ?Fee
    {
        $model = FeeModel::query()->find($id->value);

        return $model === null ? null : $this->toFee($model);
    }

    public function paginate(int $page, int $perPage, FeeFilters $filters): FeePage
    {
        $query = FeeModel::query();

        if ($filters->customerId !== null) {
            if ($filters->includeDefaults && $filters->cvuId === null) {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->where('customer_id', $filters->customerId)->orWhereNull('customer_id');
                });
            } else {
                $query->where('customer_id', $filters->customerId);
            }
        }

        if ($filters->cvuId !== null) {
            $query->where('cvu_id', $filters->cvuId);
        }

        if ($filters->type !== null) {
            $query->where('type', $filters->type->value);
        }

        if ($filters->method !== null) {
            $query->where('method', $filters->method->value);
        }

        if ($filters->active !== null) {
            $query->where('active', $filters->active);
        }

        $fees = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'customer_id', 'cvu_id', 'type', 'method', 'fee_percentage', 'fee_fix', 'active', 'deactivated_with_customer', 'requested_by'], 'page', $page);

        return new FeePage(
            array_values($fees->getCollection()->map(
                fn (FeeModel $model): Fee => $this->toFee($model),
            )->all()),
            $fees->currentPage(),
            $fees->perPage(),
            $fees->total(),
            $fees->lastPage(),
        );
    }

    private function toFee(FeeModel $model): Fee
    {
        return new Fee(
            new FeeId($model->id),
            new FeeTerms(
                $model->type,
                $model->method,
                new FeePercentage($model->fee_percentage),
                new FixedFee($model->fee_fix),
            ),
            $model->requested_by,
            $model->customer_id,
            $model->cvu_id,
            $model->active,
            $model->deactivated_with_customer,
        );
    }

    public function existsActive(?string $customerId, FeeType $type, FeeMethod $method, ?string $cvuId = null, ?FeeId $excluding = null): bool
    {
        $query = FeeModel::query()
            ->where('customer_id', $customerId)
            ->where('type', $type->value)
            ->where('method', $method->value)
            ->where('active', true);

        if ($cvuId === null) {
            $query->whereNull('cvu_id');
        } else {
            $query->where('cvu_id', $cvuId);
        }

        if ($excluding !== null) {
            $query->where('id', '!=', $excluding->value);
        }

        return $query->exists();
    }

    /** @return list<Fee> */
    public function activeForCustomer(string $customerId): array
    {
        return array_values(FeeModel::query()
            ->where('customer_id', $customerId)
            ->whereNull('cvu_id')
            ->where('active', true)
            ->get()
            ->map(fn (FeeModel $model): Fee => $this->toFee($model))
            ->all());
    }

    /** @return list<Fee> */
    public function deactivatedWithCustomer(string $customerId): array
    {
        return array_values(FeeModel::query()
            ->where('customer_id', $customerId)
            ->whereNull('cvu_id')
            ->where('deactivated_with_customer', true)
            ->get()
            ->map(fn (FeeModel $model): Fee => $this->toFee($model))
            ->all());
    }
}
