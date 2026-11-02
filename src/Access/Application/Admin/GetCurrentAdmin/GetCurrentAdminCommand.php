<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Admin\GetCurrentAdmin;

final readonly class GetCurrentAdminCommand
{
    public function __construct(
        public readonly string $adminId,
    ) {}
}
