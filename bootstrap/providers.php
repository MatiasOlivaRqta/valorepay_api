<?php

declare(strict_types=1);

use App\Providers\AccessServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\CustomersServiceProvider;

return [
    AppServiceProvider::class,
    AccessServiceProvider::class,
    AuditServiceProvider::class,
    CustomersServiceProvider::class,
];
