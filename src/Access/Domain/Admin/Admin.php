<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

final class Admin
{
    public function __construct(
        private AdminId $id,
        private AdminProfile $profile,
        private string $passwordHash,
    ) {}

    public function id(): AdminId
    {
        return $this->id;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }
}
