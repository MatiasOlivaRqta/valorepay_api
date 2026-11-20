<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\ListOwnCvus\ListOwnCvusCommand;
use ValorePay\Accounts\Application\ListOwnCvus\ListOwnCvusHandler;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

it("returns only the customer's active CVUs", function (): void {
    $cvus = new FakeCvuRepository;
    $active = Cvu::open(CvuId::generate(), 'customer-1', Provider::A, new CvuNumber('0000123400000000000011'));
    $cvus->save($active);
    $cvus->save(Cvu::open(CvuId::generate(), 'customer-1', Provider::B, new CvuNumber('0000123400000000000022'))->deactivate());
    $cvus->save(Cvu::open(CvuId::generate(), 'customer-2', Provider::A, new CvuNumber('0000123400000000000033')));

    $page = (new ListOwnCvusHandler($cvus))->handle(new ListOwnCvusCommand('customer-1', 1, 20));

    expect($page->cvus)->toHaveCount(1)
        ->and($page->cvus[0]->number()->value)->toBe('0000123400000000000011')
        ->and($page->total)->toBe(1);
});
