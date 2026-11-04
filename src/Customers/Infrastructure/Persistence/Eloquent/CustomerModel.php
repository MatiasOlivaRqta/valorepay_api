<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use ValorePay\Customers\Domain\Customer\Gender;

final class CustomerModel extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'email', 'email_verified_at', 'password', 'two_factor_secret', 'pending_two_factor_secret',
        'active', 'first_name', 'last_name', 'dob', 'transfer', 'gender', 'is_pep',
    ];

    protected $hidden = ['password', 'two_factor_secret', 'pending_two_factor_secret'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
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
