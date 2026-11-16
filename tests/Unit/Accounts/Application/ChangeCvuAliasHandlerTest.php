<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\ChangeCvuAlias\ChangeCvuAliasCommand;
use ValorePay\Accounts\Application\ChangeCvuAlias\ChangeCvuAliasHandler;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function aliasAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<array{string, string, ?string, string}> */
        public array $aliasChanges = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void {}


        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void
        {
            $this->aliasChanges[] = [$adminId, $ipAddress, $previous?->value, $cvu->alias()?->value];
        }
    };
}

it('changes the alias in the bank and locally and records the audit entry', function (): void {
    $bank = new FakeBankGateway;
    $cvus = new FakeCvuRepository;
    $audit = aliasAuditSpy();

    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias')));

    $cvu = (new ChangeCvuAliasHandler($cvus, $bank, $audit))->handle(
        new ChangeCvuAliasCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, 'new.alias'),
    );

    expect($cvu->alias()?->value)->toBe('new.alias')
        ->and($bank->aliasAttempts)->toBe(['new.alias'])
        ->and($cvus->cvus[$id->value]->alias()?->value)->toBe('new.alias')
        ->and($audit->aliasChanges)->toBe([['admin-1', '203.0.113.10', 'old.alias', 'new.alias']]);
});

it('keeps the previous alias when the bank says the alias is taken', function (): void {
    $bank = new FakeBankGateway;
    $bank->takenAliases = 1;
    $cvus = new FakeCvuRepository;
    $audit = aliasAuditSpy();
    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias')));

    expect(fn () => (new ChangeCvuAliasHandler($cvus, $bank, $audit))->handle(
        new ChangeCvuAliasCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, 'new.alias'),
    ))->toThrow(AliasAlreadyTakenException::class);

    expect($cvus->cvus[$id->value]->alias()?->value)->toBe('old.alias')
        ->and($audit->aliasChanges)->toBe([]);
});

it('keeps the previous alias when the bank is unavailable', function (): void {
    $bank = new FakeBankGateway;
    $bank->aliasFailure = new BankUnavailableException;
    $cvus = new FakeCvuRepository;
    $audit = aliasAuditSpy();
    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias')));

    expect(fn () => (new ChangeCvuAliasHandler($cvus, $bank, $audit))->handle(
        new ChangeCvuAliasCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, 'new.alias'),
    ))->toThrow(BankUnavailableException::class);

    expect($cvus->cvus[$id->value]->alias()?->value)->toBe('old.alias')
        ->and($audit->aliasChanges)->toBe([]);
});

it('fails with CvuNotFound when the CVU belongs to another customer', function (): void {
    $bank = new FakeBankGateway;
    $cvus = new FakeCvuRepository;
    $audit = aliasAuditSpy();
    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias')));

    expect(fn () => (new ChangeCvuAliasHandler($cvus, $bank, $audit))->handle(
        new ChangeCvuAliasCommand('admin-1', '203.0.113.10', 'customer-2', $id->value, 'new.alias'),
    ))->toThrow(CvuNotFoundException::class);

    expect($bank->aliasAttempts)->toBe([])
        ->and($audit->aliasChanges)->toBe([]);
});
