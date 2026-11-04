<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $code_hash
 * @property ?CarbonImmutable $used_at
 * @property string $admin_id
 */
final class AdminRecoveryCodeModel extends Model
{
    use HasUuids;

    protected $table = 'admin_recovery_codes';

    protected $fillable = ['admin_id', 'code_hash', 'used_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['used_at' => 'immutable_datetime'];
    }
}
