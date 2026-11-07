<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable|null $decision_at
 */
final class KycVerificationModel extends Model
{
    protected $table = 'kyc_verifs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'provider', 'session_id', 'customer_id', 'status',
        'decision_code', 'reason', 'decision_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'decision_at' => 'immutable_datetime',
        ];
    }
}
