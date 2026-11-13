<?php

declare(strict_types=1);

use App\Providers\AccessServiceProvider;
use App\Providers\AccountsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\CustomersServiceProvider;
use App\Providers\FeesServiceProvider;

return [
    AppServiceProvider::class,
    AccessServiceProvider::class,
    AccountsServiceProvider::class,
    AuditServiceProvider::class,
    CustomersServiceProvider::class,
    FeesServiceProvider::class,
];
