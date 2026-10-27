<?php

declare(strict_types=1);

use ValorePay\Access\Domain\Admin\Email;

it('rejects a malformed email', function (string $malformedEmail): void {
    new Email($malformedEmail);
})->with([
    'without at sign' => 'not-an-email',
    'without domain' => 'admin@',
    'without local part' => '@valorepay.test',
])->throws(InvalidArgumentException::class);
