<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuCommand;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

const CVU_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->bank = new FakeBankGateway;
    $this->cvus = new FakeCvuRepository;
});

function openCustomerCvu(): void
{
    (new OpenCustomerCvuHandler(test()->cvus, test()->bank))->handle(new OpenCustomerCvuCommand(
        CVU_CUSTOMER_ID,
        new NewCvu('Acme', '30500010912', 'J'),
    ));
}

function onlyCvu(): Cvu
{
    expect(test()->cvus->cvus)->toHaveCount(1);

    return array_values(test()->cvus->cvus)[0];
}

it('opens an active CVU in bank A with balance 0 and an alias', function (): void {
    openCustomerCvu();

    $cvu = onlyCvu();
    expect($this->bank->createdCvus)->toEqual([new NewCvu('Acme', '30500010912', 'J')])
        ->and($cvu->customerId())->toBe(CVU_CUSTOMER_ID)
        ->and($cvu->provider())->toBe(Provider::A)
        ->and($cvu->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($cvu->balanceInCents())->toBe(0)
        ->and($cvu->isActive())->toBeTrue()
        ->and($cvu->alias()?->value)->toBe($this->bank->aliasAttempts[0]);
});

it('does not open a second CVU for a customer who already has one', function (): void {
    openCustomerCvu();
    openCustomerCvu();

    onlyCvu();
    expect($this->bank->createdCvus)->toHaveCount(1);
});

it('assigns another alias when the generated one is taken', function (): void {
    $this->bank->takenAliases = 2;

    openCustomerCvu();

    expect($this->bank->aliasAttempts)->toHaveCount(3)
        ->and(onlyCvu()->alias()?->value)->toBe($this->bank->aliasAttempts[2]);
});

it('keeps the CVU without alias when the alias cannot be assigned', function (Closure $breakAlias, string $exception): void {
    $breakAlias($this->bank);

    expect(fn () => openCustomerCvu())->toThrow($exception);

    $cvu = onlyCvu();
    expect($cvu->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($cvu->alias())->toBeNull();
})->with([
    '5 taken aliases' => [fn (FakeBankGateway $bank) => $bank->takenAliases = 5, AliasAlreadyTakenException::class],
    'bank error' => [fn (FakeBankGateway $bank) => $bank->aliasFailure = new RuntimeException('Bank unavailable'), RuntimeException::class],
]);

it("adopts the bank's existing CVU for the CUIT instead of creating one", function (): void {
    $this->bank->existingCvus['30500010912'] = new ExistingBankCvu(new CvuNumber(FakeBankGateway::CVU), null);

    openCustomerCvu();

    $cvu = onlyCvu();
    expect($this->bank->createdCvus)->toBe([])
        ->and($cvu->customerId())->toBe(CVU_CUSTOMER_ID)
        ->and($cvu->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($cvu->alias()?->value)->toBe($this->bank->aliasAttempts[0]);
});

it('keeps the alias of the adopted CVU', function (): void {
    $this->bank->existingCvus['30500010912'] = new ExistingBankCvu(new CvuNumber(FakeBankGateway::CVU), new Alias('acme.pagos'));

    openCustomerCvu();

    expect($this->bank->createdCvus)->toBe([])
        ->and($this->bank->aliasAttempts)->toBe([])
        ->and(onlyCvu()->alias()?->value)->toBe('acme.pagos');
});

it('keeps the CVU without alias when the given alias is taken after the check', function (): void {
    $this->bank->takenAliases = 1;

    $cvu = (new OpenCustomerCvuHandler($this->cvus, $this->bank))->handle(new OpenCustomerCvuCommand(
        CVU_CUSTOMER_ID,
        new NewCvu('Acme', '30500010912', 'J'),
        new Alias('acme.pagos'),
        false,
    ));

    expect($this->bank->aliasAttempts)->toBe(['acme.pagos'])
        ->and($cvu?->alias())->toBeNull()
        ->and(onlyCvu()->alias())->toBeNull();
});

it('saves the CVU with the provider that created it', function (): void {
    $this->bank = new FakeBankGateway(Provider::B);

    openCustomerCvu();

    expect(onlyCvu()->provider())->toBe(Provider::B);
});
