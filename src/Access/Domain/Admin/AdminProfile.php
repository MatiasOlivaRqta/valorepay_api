<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

final readonly class AdminProfile
{
    public function __construct(
        public readonly string $name,
        public readonly Email $email,
    ) {}
}
