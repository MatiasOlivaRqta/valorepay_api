<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

final readonly class IssuedToken
{
    public function __construct(
        public readonly string $token,
        public readonly \DateTimeImmutable $expiresAt,
    ) {}
}
