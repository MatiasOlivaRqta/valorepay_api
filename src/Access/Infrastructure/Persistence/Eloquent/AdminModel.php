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

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
