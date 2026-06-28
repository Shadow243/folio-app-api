<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\Account\AccountNotFoundException;
use App\Models\Account;
use App\Models\Organisation;
use Illuminate\Support\Collection;

class AccountRepository implements AccountRepositoryInterface
{
    public function findOrFail(string $id): Account
    {
        return Account::findOr($id, fn () => throw new AccountNotFoundException());
    }

    /** @return Collection<int, Account> */
    public function forOrganisation(Organisation $organisation): Collection
    {
        $startOfMonth = now()->startOfMonth();

        return Account::forOrganisation($organisation->id)
            ->withCount([
                // Somme des revenus approuvés ce mois (via selectRaw subquery)
                'transactions as income_this_month' => fn ($q) => $q
                    ->selectRaw('COALESCE(SUM(amount), 0)')
                    ->where('type', TransactionType::Income->value)
                    ->where('status', TransactionStatus::Approved->value)
                    ->where('transacted_at', '>=', $startOfMonth),

                'transactions as expenses_this_month' => fn ($q) => $q
                    ->selectRaw('COALESCE(SUM(amount), 0)')
                    ->where('type', TransactionType::Expense->value)
                    ->where('status', TransactionStatus::Approved->value)
                    ->where('transacted_at', '>=', $startOfMonth),
            ])
            ->orderByDesc('created_at')
            ->get();
    }

    public function create(array $data): Account
    {
        return Account::create($data);
    }

    public function update(Account $account, array $data): Account
    {
        $account->update($data);

        return $account->fresh();
    }

    public function delete(Account $account): void
    {
        $account->delete();
    }
}
