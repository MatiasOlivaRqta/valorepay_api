<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface VerificationEmailSenderInterface
{
    public function send(string $email, string $link): void;
}
