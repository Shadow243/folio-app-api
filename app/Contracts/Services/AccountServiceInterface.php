<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Account;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Collection;

interface AccountServiceInterface
{
    public function create(Organisation $organisation, User $creator, array $data): Account;

    public function update(Account $account, array $data): Account;

    public function delete(Account $account): void;

    /** @return Collection<int, Account> */
    public function listForOrganisation(Organisation $organisation): Collection;

    /** Credit the account (increase balance). Amount in cents. */
    public function credit(Account $account, int $amountInCents): void;

    /** Debit the account (decrease balance). Amount in cents. */
    public function debit(Account $account, int $amountInCents): void;
}
