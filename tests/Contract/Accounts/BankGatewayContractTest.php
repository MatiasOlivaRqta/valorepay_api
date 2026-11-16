<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\TestCase;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\ExistingBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorClient;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorGateway;

uses(TestCase::class);

const BANK_SIMULATOR_CVU = '0000123400123456789012';
const BANK_SIMULATOR_TAKEN_ALIAS = 'casa.luna.perro';

beforeEach(function (): void {
    config(['banks.psp_code' => '1234']);

    Http::preventStrayRequests();
    Http::fake([
        'bank.test/api/v1/banks/a/cvus?cuit=30500010912' => Http::response(['message' => 'CVUs found', 'data' => [
            ['id' => 'b1', 'cvu' => BANK_SIMULATOR_CVU, 'alias' => 'rio.mesa.nube', 'ownerName' => 'Acme', 'cuit' => '30500010912', 'personType' => 'J', 'pspCode' => '1234', 'createdAt' => '2026-11-01T10:00:00.000Z'],
            ['id' => 'b2', 'cvu' => '0000123400999999999999', 'alias' => null, 'ownerName' => 'Acme', 'cuit' => '30500010912', 'personType' => 'J', 'pspCode' => '1234', 'createdAt' => '2026-11-02T10:00:00.000Z'],
        ]], 200),
        'bank.test/api/v1/banks/a/cvus?cuit=20123456786' => Http::response(['message' => 'CVUs found', 'data' => []], 200),
        'bank.test/api/v1/banks/*/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => BANK_SIMULATOR_CVU]], 201),
        'bank.test/api/v1/banks/*/cvus/*/alias' => fn ($request) => $request['alias'] === BANK_SIMULATOR_TAKEN_ALIAS
            ? Http::response(['message' => 'Alias already taken', 'data' => null, 'code' => 'ALIAS_ALREADY_TAKEN'], 409)
            : Http::response(['message' => 'Alias assigned', 'data' => ['alias' => $request['alias']]], 200),
        'bank.test/api/v1/banks/*/cvus/*/close' => Http::response(['message' => 'CVU closed', 'data' => ['cvu' => BANK_SIMULATOR_CVU]], 200),
        'closed.test/*' => Http::response(['message' => 'CVU already closed', 'data' => null, 'code' => 'CVU_ALREADY_CLOSED'], 409),
        'timeout.test/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        'refused.test/*' => fn () => throw new ConnectionException('cURL error 7: Failed to connect'),
        'down.test/*' => Http::response(['message' => 'Bank unavailable', 'data' => null, 'code' => 'BANK_UNAVAILABLE'], 503),
    ]);
});

function bankSimulatorGateway(Provider $provider, string $baseUrl = 'https://bank.test'): BankSimulatorGateway
{
    return new BankSimulatorGateway(
        new BankSimulatorClient($baseUrl, strtolower($provider->value), 'test-bank-key'),
        $provider,
    );
}

dataset('bank gateways', [
    'fake' => [fn () => new FakeBankGateway, Provider::A, function (FakeBankGateway $bank): void {
        $bank->takenAliases = 1;
    }],
    'fake bank B' => [fn () => new FakeBankGateway(Provider::B), Provider::B, function (FakeBankGateway $bank): void {
        $bank->takenAliases = 1;
    }],
    'bank simulator A' => [fn () => bankSimulatorGateway(Provider::A), Provider::A, fn () => null],
    'bank simulator B' => [fn () => bankSimulatorGateway(Provider::B), Provider::B, fn () => null],
]);

it('creates a CVU and assigns the alias', function (Closure $gateway, Provider $provider, Closure $takeAlias): void {
    $bank = $gateway();

    $created = $bank->createCvu(new NewCvu('Acme', '30500010912', 'J'));
    $bank->assignAlias($provider, $created->number, new Alias('rio.mesa.nube'));

    expect($created)->toEqual(new CreatedBankCvu(new CvuNumber(BANK_SIMULATOR_CVU), $provider));
})->with('bank gateways');

it('throws AliasAlreadyTakenException on a taken alias', function (Closure $gateway, Provider $provider, Closure $takeAlias): void {
    $bank = $gateway();
    $takeAlias($bank);

    $bank->assignAlias($provider, new CvuNumber(BANK_SIMULATOR_CVU), new Alias(BANK_SIMULATOR_TAKEN_ALIAS));
})->with('bank gateways')->throws(AliasAlreadyTakenException::class);

it('sends the request to its own bank with its API key', function (): void {
    bankSimulatorGateway(Provider::B)->createCvu(new NewCvu('Acme', '30500010912', 'J'));

    Http::assertSent(fn ($request): bool => $request->url() === 'https://bank.test/api/v1/banks/b/cvus'
        && $request->hasHeader('X-Api-Key', 'test-bank-key'));
});

it('throws BankUnavailableException when the bank times out', function (): void {
    bankSimulatorGateway(Provider::A, 'https://timeout.test')->createCvu(new NewCvu('Acme', '30500010912', 'J'));
})->throws(BankUnavailableException::class);

it('throws BankRejectedException when the bank refuses the connection', function (): void {
    bankSimulatorGateway(Provider::A, 'https://refused.test')->createCvu(new NewCvu('Acme', '30500010912', 'J'));
})->throws(BankRejectedException::class);

it('throws BankRejectedException when the bank answers 5xx', function (): void {
    bankSimulatorGateway(Provider::A, 'https://down.test')->createCvu(new NewCvu('Acme', '30500010912', 'J'));
})->throws(BankRejectedException::class);

dataset('bank lookups', [
    'fake' => [function (): FakeBankGateway {
        $bank = new FakeBankGateway;
        $bank->existingCvus['30500010912'] = new ExistingBankCvu(new CvuNumber(BANK_SIMULATOR_CVU), new Alias('rio.mesa.nube'));

        return $bank;
    }],
    'bank simulator' => [fn () => bankSimulatorGateway(Provider::A)],
]);

it('finds the existing CVU for a CUIT', function (Closure $gateway): void {
    expect($gateway()->findCvuByCuit('30500010912'))
        ->toEqual(new ExistingBankCvu(new CvuNumber(BANK_SIMULATOR_CVU), new Alias('rio.mesa.nube')));
})->with('bank lookups');

it('returns null when the CUIT has none', function (Closure $gateway): void {
    expect($gateway()->findCvuByCuit('20123456786'))->toBeNull();
})->with('bank lookups');

it('closes a CVU in its bank', function (): void {
    bankSimulatorGateway(Provider::B)->closeCvu(Provider::B, new CvuNumber(BANK_SIMULATOR_CVU));

    Http::assertSent(fn ($request): bool => $request->method() === 'POST'
        && $request->url() === 'https://bank.test/api/v1/banks/b/cvus/'.BANK_SIMULATOR_CVU.'/close'
        && $request->hasHeader('X-Api-Key', 'test-bank-key'));
});

it("treats the bank's CVU_ALREADY_CLOSED as closed", function (): void {
    bankSimulatorGateway(Provider::A, 'https://closed.test')->closeCvu(Provider::A, new CvuNumber(BANK_SIMULATOR_CVU));

    expect(true)->toBeTrue();
});

it('throws BankRejectedException when the bank answers 5xx while closing', function (): void {
    bankSimulatorGateway(Provider::A, 'https://down.test')->closeCvu(Provider::A, new CvuNumber(BANK_SIMULATOR_CVU));
})->throws(BankRejectedException::class);
