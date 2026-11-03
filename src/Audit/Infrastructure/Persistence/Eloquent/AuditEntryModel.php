<?php

declare(strict_types=1);

namespace ValorePay\Audit\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class AuditEntryModel extends Model
{
    use HasUuids;

    protected $table = 'audit_system';

    protected $fillable = ['id', 'actor_type', 'actor_id', 'action', 'ip_address', 'occurred_at'];

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'immutable_datetime'];
    }
}
