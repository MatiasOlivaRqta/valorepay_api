<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use ValorePay\Customers\Domain\Customer\Gender;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

final class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = ['Alex', 'Jordan', 'Taylor', 'Morgan', 'Casey', 'Riley', 'Cameron', 'Jamie', 'Avery'];
        $lastNames = ['Garcia', 'Lopez', 'Martinez', 'Perez', 'Romero'];

        foreach ($firstNames as $firstNameIndex => $firstName) {
            foreach ($lastNames as $lastNameIndex => $lastName) {
                CustomerModel::withTrashed()->updateOrCreate(
                    ['email' => strtolower($firstName.'.'.$lastName).'@valorepay.test'],
                    [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'dob' => sprintf('198%d-0%d-15', $firstNameIndex, $lastNameIndex + 1),
                        'gender' => Gender::NotSpecified,
                        'active' => true,
                        'transfer' => false,
                        'is_pep' => false,
                        'password' => null,
                    ],
                );
            }
        }
    }
}
