<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeType;

/**
 * @property string $id
 * @property string|null $customer_id
 * @property string|null $cvu_id
 * @property FeeType $type
 * @property FeeMethod $method
 * @property int $fee_percentage
 * @property int $fee_fix
 * @property bool $active
 * @property bool $deactivated_with_customer
 * @property string $requested_by
 */
final class FeeModel extends Model
{
    protected $table = 'fees';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'customer_id', 'cvu_id', 'type', 'method', 'fee_percentage', 'fee_fix', 'active', 'deactivated_with_customer', 'requested_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => FeeType::class,
            'method' => FeeMethod::class,
            'fee_percentage' => 'integer',
            'fee_fix' => 'integer',
            'active' => 'boolean',
            'deactivated_with_customer' => 'boolean',
        ];
    }
}
