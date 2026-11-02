<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User;
use Laravel\Sanctum\HasApiTokens;

final class AdminModel extends User
{
    use HasApiTokens, HasUuids;

    protected $table = 'admins';

    protected $fillable = ['name', 'email', 'password', 'two_factor_secret', 'pending_two_factor_secret'];

    protected $hidden = ['password', 'two_factor_secret', 'pending_two_factor_secret'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'pending_two_factor_secret' => 'encrypted',
        ];
    }
}
