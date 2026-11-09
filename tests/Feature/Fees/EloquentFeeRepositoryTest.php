<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;
use ValorePay\Fees\Infrastructure\Persistence\Eloquent\EloquentFeeRepository;

uses(RefreshDatabase::class);

function storedFee(?string $customerId, bool $active = true, FeeMethod $method = FeeMethod::Cvu): Fee
{
    return new Fee(
        new FeeId((string) Str::uuid7()),
        new FeeTerms(FeeType::Deposit, $method, new FeePercentage(150), new FixedFee(1000)),
        (string) Str::uuid7(),
        $customerId,
        null,
        $active,
    );
}

function activeFeeCount(): int
{
    return DB::table('fees')->where('active', true)->count();
}

it('rejects a second active fee for the same combination', function (?string $customerId): void {
    $fees = new EloquentFeeRepository;
    $fees->save(storedFee($customerId));

    expect(fn () => $fees->save(storedFee($customerId)))->toThrow(ActiveFeeAlreadyExistsException::class)
        ->and(activeFeeCount())->toBe(1);
})->with([
    'two default fees' => [null],
    'two fees of the same customer' => ['0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e77'],
]);

it('rejects reactivating a fee while another one is active for the same combination', function (): void {
    $fees = new EloquentFeeRepository;
    $fees->save(storedFee(null));
    $inactive = storedFee(null, active: false);
    $fees->save($inactive);

    $inactive->reactivate();

    expect(fn () => $fees->save($inactive))->toThrow(ActiveFeeAlreadyExistsException::class)
        ->and(activeFeeCount())->toBe(1)
        ->and(DB::table('fees')->where('id', $inactive->id()->value)->value('active'))->toBeFalse();
});

it('accepts active fees for different combinations and several inactive fees of the same one', function (): void {
    $fees = new EloquentFeeRepository;

    $fees->save(storedFee(null));
    $fees->save(storedFee('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e77'));
    $fees->save(storedFee(null, method: FeeMethod::Qr));
    $fees->save(storedFee(null, active: false));
    $fees->save(storedFee(null, active: false));

    expect(activeFeeCount())->toBe(3)
        ->and(DB::table('fees')->count())->toBe(5);
});

it('keeps every fee when the index migration is rolled back and applied again', function (): void {
    $fees = new EloquentFeeRepository;
    $first = storedFee(null);
    $fees->save($first);
    $fees->save(storedFee(null, active: false));
    $migration = require database_path('migrations/2026_11_15_000000_add_unique_active_fee_index_to_fees_table.php');

    $migration->down();
    $fees->save(storedFee(null));
    DB::table('fees')->where('id', $first->id()->value)->update(['active' => false]);
    $migration->up();

    expect(DB::table('fees')->count())->toBe(3)
        ->and(fn () => $fees->save(storedFee(null)))->toThrow(ActiveFeeAlreadyExistsException::class);
});
