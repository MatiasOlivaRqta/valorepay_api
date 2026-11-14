<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;
use ValorePay\Accounts\Domain\Cvu\Provider;

function domainCvu(): Cvu
{
    return Cvu::open(CvuId::generate(), 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias'));
}

it('deactivates an active CVU and reactivates an inactive one', function (): void {
    $active = domainCvu();

    $inactive = $active->deactivate();
    $reactivated = $inactive->reactivate();

    expect($inactive->isActive())->toBeFalse()
        ->and($inactive->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($inactive->alias()?->value)->toBe('old.alias')
        ->and($active->isActive())->toBeTrue()
        ->and($reactivated->isActive())->toBeTrue()
        ->and($reactivated->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($reactivated->alias()?->value)->toBe('old.alias');
});

it('fails when deactivating an inactive CVU', function (): void {
    domainCvu()->deactivate()->deactivate();
})->throws(CvuAlreadyInactiveException::class);

it('fails when reactivating an active CVU', function (): void {
    domainCvu()->reactivate();
})->throws(CvuAlreadyActiveException::class);
