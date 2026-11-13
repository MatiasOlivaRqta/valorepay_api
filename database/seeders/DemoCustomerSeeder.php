<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;
use ValorePay\Customers\Domain\CustomerDocument\Cuit;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

final class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $documents = app(CustomerDocumentRepositoryInterface::class);
        $firstNames = ['Alex', 'Jordan', 'Taylor', 'Morgan', 'Casey', 'Riley', 'Cameron', 'Jamie', 'Avery'];
        $lastNames = ['Garcia', 'Lopez', 'Martinez', 'Perez', 'Romero'];

        foreach ($firstNames as $firstNameIndex => $firstName) {
            foreach ($lastNames as $lastNameIndex => $lastName) {
                $customer = CustomerModel::withTrashed()->updateOrCreate(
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
                $documents->addIfAbsent(
                    new CustomerId($customer->id),
                    DocumentType::TaxId,
                    Cuit::generate(CustomerType::Client, Gender::NotSpecified)->value,
                );
            }
        }
    }
}
