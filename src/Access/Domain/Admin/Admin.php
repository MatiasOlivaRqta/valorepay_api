<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

final class Admin
{
    public const UNKNOWN_ADMIN_PASSWORD_HASH = '$2y$12$ek.RZcpPHQobn.n5spU.0uL6m.n9QbkGFOHfmOop.m4Uv3OANMINy';

    public function __construct(
        private AdminId $id,
        private AdminProfile $profile,
        private string $passwordHash,
    ) {}

    public function id(): AdminId
    {
        return $this->id;
    }

    public function profile(): AdminProfile
    {
        return $this->profile;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }
}
