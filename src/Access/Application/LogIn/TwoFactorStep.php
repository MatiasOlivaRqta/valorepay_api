<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

enum TwoFactorStep: string
{
    case Setup = 'setup';
    case Challenge = 'challenge';
}
