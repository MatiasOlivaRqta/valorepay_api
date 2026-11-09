<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Str;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;
use ValorePay\Fees\Domain\Fee\FeeType;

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
            'requested_by' => $fee->requestedBy(),
        ]);
        $model->id = $fee->id()->value;
        $model->save();
    }

    public function existsActiveDefault(FeeType $type, FeeMethod $method): bool
    {
        return FeeModel::query()
            ->whereNull('customer_id')
            ->whereNull('cvu_id')
            ->where('type', $type->value)
            ->where('method', $method->value)
            ->where('active', true)
            ->exists();
    }
}
