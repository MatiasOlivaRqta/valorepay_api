<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\TestCase;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorGateway;

uses(TestCase::class);

const BANK_SIMULATOR_CVU = '0000123400123456789012';
const BANK_SIMULATOR_TAKEN_ALIAS = 'casa.luna.perro';

beforeEach(function (): void {
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.psp_code' => '1234',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'bank.test/api/v1/banks/a/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => BANK_SIMULATOR_CVU]], 201),
        'bank.test/api/v1/banks/a/cvus/*/alias' => fn ($request) => $request['alias'] === BANK_SIMULATOR_TAKEN_ALIAS
            ? Http::response(['message' => 'Alias already taken', 'data' => null, 'code' => 'ALIAS_ALREADY_TAKEN'], 409)
            : Http::response(['message' => 'Alias assigned', 'data' => ['alias' => $request['alias']]], 200),
    ]);
});

dataset('bank gateways', [
    'fake' => [fn () => new FakeBankGateway, FakeBankGateway::CVU, function (FakeBankGateway $bank): void {
        $bank->takenAliases = 1;
    }],
    'bank simulator' => [fn () => app(BankSimulatorGateway::class), BANK_SIMULATOR_CVU, fn () => null],
]);

it('creates a CVU and assigns the alias', function (Closure $gateway, string $expectedCvu, Closure $takeAlias): void {
    $bank = $gateway();

    $cvu = $bank->createCvu(new NewCvu('Acme', '30500010912', 'J'));
    $bank->assignAlias($cvu, new Alias('rio.mesa.nube'));

    expect($cvu)->toEqual(new CvuNumber($expectedCvu));
})->with('bank gateways');

it('throws AliasAlreadyTakenException on a taken alias', function (Closure $gateway, string $expectedCvu, Closure $takeAlias): void {
    $bank = $gateway();
    $takeAlias($bank);

    $bank->assignAlias(new CvuNumber($expectedCvu), new Alias(BANK_SIMULATOR_TAKEN_ALIAS));
})->with('bank gateways')->throws(AliasAlreadyTakenException::class);
