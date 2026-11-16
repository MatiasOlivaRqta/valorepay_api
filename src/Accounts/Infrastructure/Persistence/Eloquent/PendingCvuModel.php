<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class PendingCvuModel extends Model
{
    protected $table = 'pending_cvus';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'customer_id', 'status', 'attempts', 'last_attempt_at',
    ];
}
