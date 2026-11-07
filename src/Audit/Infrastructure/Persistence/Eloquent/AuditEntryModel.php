<?php

declare(strict_types=1);

namespace ValorePay\Audit\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class AuditEntryModel extends Model
{
    use HasUuids;

    protected $table = 'audit_system';

    protected $fillable = ['id', 'actor_type', 'actor_id', 'action', 'ip_address', 'occurred_at', 'target_type', 'target_id', 'old_values', 'new_values'];

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
