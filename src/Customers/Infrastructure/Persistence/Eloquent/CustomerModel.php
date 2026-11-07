<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;

/**
 * @property CustomerType $type
 * @property Carbon|null $dob
 * @property Gender|null $gender
 * @property CarbonImmutable|null $verification_email_sent_at
 */
final class CustomerModel extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'email', 'email_verified_at', 'password', 'two_factor_secret', 'pending_two_factor_secret',
        'active', 'first_name', 'last_name', 'dob', 'transfer', 'gender', 'is_pep', 'type', 'nick',
        'verification_email_sent_at',
    ];

    protected $hidden = ['password', 'two_factor_secret', 'pending_two_factor_secret'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
            'email_verified_at' => 'datetime',
            'verification_email_sent_at' => 'immutable_datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'pending_two_factor_secret' => 'encrypted',
            'dob' => 'date',
            'gender' => Gender::class,
            'active' => 'boolean',
            'transfer' => 'boolean',
            'is_pep' => 'boolean',
        ];
    }
}
