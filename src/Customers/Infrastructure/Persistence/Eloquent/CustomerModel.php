<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;

/**
 * @property CustomerType $type
 * @property Carbon|null $dob
 * @property Gender|null $gender
 * @property CarbonImmutable|null $verification_email_sent_at
 * @property CarbonImmutable|null $password_token_expires_at
 * @property CarbonImmutable|null $email_confirmation_token_expires_at
 */
final class CustomerModel extends User
{
    use HasApiTokens, HasUuids, SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'email', 'email_verified_at', 'password', 'two_factor_secret', 'pending_two_factor_secret',
        'active', 'first_name', 'last_name', 'dob', 'transfer', 'gender', 'is_pep', 'type', 'nick',
        'verification_email_sent_at', 'password_token', 'password_token_expires_at',
        'email_confirmation_token', 'email_confirmation_token_expires_at',
    ];

    protected $hidden = ['email_confirmation_token', 'email_confirmation_token_expires_at', 'password', 'password_token', 'password_token_expires_at', 'two_factor_secret', 'pending_two_factor_secret'];

    /** @return HasMany<CustomerRecoveryCodeModel, $this> */
    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(CustomerRecoveryCodeModel::class, 'customer_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
            'email_verified_at' => 'datetime',
            'verification_email_sent_at' => 'immutable_datetime',
            'password' => 'hashed',
            'password_token_expires_at' => 'immutable_datetime',
            'email_confirmation_token_expires_at' => 'immutable_datetime',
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
