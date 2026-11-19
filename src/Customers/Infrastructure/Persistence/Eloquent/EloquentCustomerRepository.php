<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerFilters;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerPage;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\CustomerStatusFilter;
use ValorePay\Customers\Domain\Customer\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Customers\Domain\Customer\RecoveryCode;

final class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function nextId(): CustomerId
    {
        return new CustomerId((string) Str::uuid());
    }

    public function save(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $model = $this->saveCustomer($customer);

            foreach ($customer->recoveryCodes() as $code) {
                $this->persistRecoveryCode($model, $code);
            }
        });
    }

    private function saveCustomer(Customer $customer): CustomerModel
    {
        $profile = $customer->profile();
        $model = CustomerModel::withTrashed()->findOrNew($customer->id()->value);
        $model->fill([
            'email' => $customer->email(),
            'email_verified_at' => $customer->emailVerifiedAt(),
            'email_confirmation_token' => $customer->emailConfirmationTokenHash(),
            'email_confirmation_token_expires_at' => $customer->emailConfirmationTokenExpiresAt(),
            'active' => $customer->active(),
            'transfer' => $customer->transfer(),
            'type' => $profile->type,
            'nick' => $profile->nick,
            'first_name' => $profile->firstName,
            'last_name' => $profile->lastName,
            'dob' => $profile->dob,
            'gender' => $profile->gender,
            'is_pep' => $profile->isPep,
            'verification_email_sent_at' => $customer->verificationEmailSentAt(),
            'password' => $customer->passwordHash(),
            'two_factor_secret' => $customer->twoFactorSecret(),
            'pending_two_factor_secret' => $customer->pendingTwoFactorSecret(),
            'password_token' => $customer->passwordTokenHash(),
            'password_token_expires_at' => $customer->passwordTokenExpiresAt(),
        ]);
        $model->id = $customer->id()->value;
        $model->deleted_at = $customer->deletedAt() === null ? null : Carbon::instance($customer->deletedAt());
        $model->save();

        return $model;
    }

    private function persistRecoveryCode(CustomerModel $model, RecoveryCode $code): void
    {
        if ($code->usedAt === null) {
            $model->recoveryCodes()->firstOrCreate(
                ['code_hash' => $code->hash],
                ['used_at' => $code->usedAt],
            );

            return;
        }

        $updated = $model->recoveryCodes()
            ->where('code_hash', $code->hash)
            ->whereNull('used_at')
            ->update(['used_at' => $code->usedAt]);

        if ($updated > 0) {
            return;
        }

        $storedCode = $model->recoveryCodes()->where('code_hash', $code->hash)->first();

        if ($storedCode !== null && $storedCode->used_at !== null && $storedCode->used_at != $code->usedAt) {
            throw new RecoveryCodeNotFoundException;
        }

        $model->recoveryCodes()->firstOrCreate(
            ['code_hash' => $code->hash],
            ['used_at' => $code->usedAt],
        );
    }

    public function findById(CustomerId $id): ?Customer
    {
        $model = CustomerModel::withTrashed()->with('recoveryCodes')->find($id->value);

        if ($model === null) {
            return null;
        }

        return $this->toCustomer($model);
    }

    public function isActive(CustomerId $id): bool
    {
        return CustomerModel::query()
            ->whereKey($id->value)
            ->where('active', true)
            ->exists();
    }

    public function findByIdForUpdate(CustomerId $id): ?Customer
    {
        $model = CustomerModel::withTrashed()->with('recoveryCodes')->lockForUpdate()->find($id->value);

        if ($model === null) {
            return null;
        }

        return $this->toCustomer($model);
    }

    public function findByPasswordTokenForUpdate(string $tokenHash): ?Customer
    {
        $model = CustomerModel::query()->with('recoveryCodes')->where('password_token', $tokenHash)->lockForUpdate()->first();

        return $model === null ? null : $this->toCustomer($model);
    }

    public function findByEmailConfirmationTokenForUpdate(string $tokenHash): ?Customer
    {
        $model = CustomerModel::withTrashed()->with('recoveryCodes')->where('email_confirmation_token', $tokenHash)->lockForUpdate()->first();

        return $model === null ? null : $this->toCustomer($model);
    }

    public function findByEmailForUpdate(string $email): ?Customer
    {
        $model = CustomerModel::query()->with('recoveryCodes')->whereRaw('lower(email) = ?', [mb_strtolower($email)])->lockForUpdate()->first();

        return $model === null ? null : $this->toCustomer($model);
    }

    public function findByEmail(string $email): ?Customer
    {
        $model = CustomerModel::query()->with('recoveryCodes')->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first();

        return $model === null ? null : $this->toCustomer($model);
    }

    public function paginate(int $page, int $perPage, CustomerFilters $filters): CustomerPage
    {
        $customers = $this->filteredQuery($filters)
            ->with('recoveryCodes')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['email_verified_at', 'id', 'first_name', 'last_name', 'email', 'active', 'transfer', 'deleted_at', 'type', 'nick', 'dob', 'gender', 'is_pep', 'verification_email_sent_at', 'password', 'password_token', 'password_token_expires_at', 'email_confirmation_token', 'email_confirmation_token_expires_at', 'two_factor_secret', 'pending_two_factor_secret'], 'page', $page);

        return new CustomerPage(
            array_values($customers->getCollection()->map(
                fn (CustomerModel $model): Customer => $this->toCustomer($model),
            )->all()),
            $customers->total(),
            $customers->currentPage(),
            $customers->perPage(),
            $customers->lastPage(),
        );
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function emailsByIds(array $ids): array
    {
        return CustomerModel::query()
            ->whereIn('id', $ids)
            ->pluck('email', 'id')
            ->all();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function activeIdsAmong(array $ids): array
    {
        return array_values(CustomerModel::query()
            ->whereIn('id', $ids)
            ->where('active', true)
            ->pluck('id')
            ->all());
    }

    private function toCustomer(CustomerModel $model): Customer
    {
        return new Customer(
            new CustomerId($model->id),
            $model->email,
            new CustomerProfile(
                $model->type,
                $model->nick,
                $model->first_name,
                $model->last_name,
                $model->dob?->toDateTimeImmutable(),
                $model->gender,
                $model->is_pep,
            ),
            $model->active,
            $model->transfer,
            $model->deleted_at?->toDateTimeImmutable(),
            $model->verification_email_sent_at,
            $model->password,
            $model->password_token,
            $model->password_token_expires_at,
            $model->email_verified_at === null ? null : Carbon::parse($model->email_verified_at)->toDateTimeImmutable(),
            $model->email_confirmation_token,
            $model->email_confirmation_token_expires_at,
            $model->two_factor_secret,
            $model->pending_two_factor_secret,
            array_values($model->recoveryCodes->map(
                static fn (CustomerRecoveryCodeModel $code): RecoveryCode => new RecoveryCode($code->code_hash, $code->used_at),
            )->all()),
        );
    }

    /** @return Builder<CustomerModel> */
    private function filteredQuery(CustomerFilters $filters): Builder
    {
        $query = match ($filters->status) {
            CustomerStatusFilter::Active => CustomerModel::withTrashed()->whereNull('deleted_at')->where('active', true),
            CustomerStatusFilter::Pending => CustomerModel::withTrashed()->whereNull('deleted_at')->where('active', false),
            CustomerStatusFilter::Deactivated => CustomerModel::withTrashed()->whereNotNull('deleted_at'),
            null => CustomerModel::withTrashed(),
        };

        $search = $filters->search;

        if ($search !== null) {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->whereRaw("((first_name || ' ' || last_name) ILIKE ? OR email ILIKE ? OR nick ILIKE ?)", [$pattern, $pattern, $pattern]);
        }

        if ($filters->transfer !== null) {
            $query->where('transfer', $filters->transfer);
        }

        return $query;
    }
}
