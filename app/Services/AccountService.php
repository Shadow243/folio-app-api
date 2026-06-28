<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Contracts\Services\AccountServiceInterface;
use App\Events\Account\AccountCreated;
use App\Exceptions\Account\InsufficientBalanceException;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Collection;

class AccountService implements AccountServiceInterface
{
    public function __construct(
        private readonly AccountRepositoryInterface $repository,
    ) {}

    public function create(Organisation $organisation, User $creator, array $data): Account
    {
        $account = $this->repository->create(array_merge($data, [
            'organisation_id' => $organisation->id,
            'created_by'      => $creator->id,
            'balance'         => $data['initial_balance'] ?? 0,
        ]));

        AccountCreated::dispatch($account);

        return $account;
    }

    public function update(Account $account, array $data): Account
    {
        return $this->repository->update($account, $data);
    }

    public function delete(Account $account): void
    {
        $this->repository->delete($account);
    }

    /** @return Collection<int, Account> */
    public function listForOrganisation(Organisation $organisation): Collection
    {
        return $this->repository->forOrganisation($organisation);
    }

    public function credit(Account $account, int $amountInCents): void
    {
        $account->credit($amountInCents);
    }

    public function debit(Account $account, int $amountInCents): void
    {
        if (! $account->hasSufficientBalance($amountInCents)) {
            throw new InsufficientBalanceException();
        }

        $account->debit($amountInCents);
    }
}
