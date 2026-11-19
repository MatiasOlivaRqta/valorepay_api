<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $code_hash
 * @property ?CarbonImmutable $used_at
 * @property string $customer_id
 */
final class CustomerRecoveryCodeModel extends Model
{
    use HasUuids;

    protected $table = 'customer_recovery_codes';

    protected $fillable = ['customer_id', 'code_hash', 'used_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['used_at' => 'immutable_datetime'];
    }
}
