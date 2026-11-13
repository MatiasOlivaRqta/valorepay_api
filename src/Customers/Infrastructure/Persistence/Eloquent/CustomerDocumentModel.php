<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class CustomerDocumentModel extends Model
{
    protected $table = 'customer_docs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'customer_id', 'type', 'doc',
    ];
}
