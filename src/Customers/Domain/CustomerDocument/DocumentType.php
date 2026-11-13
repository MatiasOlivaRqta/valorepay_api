<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\CustomerDocument;

enum DocumentType: string
{
    case NationalId = 'NATIONALID';
    case Passport = 'PASSPORT';
    case TaxId = 'TAXID';
}
