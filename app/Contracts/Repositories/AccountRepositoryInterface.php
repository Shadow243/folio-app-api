<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Account;
use App\Models\Organisation;
use Illuminate\Support\Collection;

interface AccountRepositoryInterface
{
    public function findOrFail(string $id): Account;

    /** @return Collection<int, Account> */
    public function forOrganisation(Organisation $organisation): Collection;

    public function create(array $data): Account;

    public function update(Account $account, array $data): Account;

    public function delete(Account $account): void;
}
