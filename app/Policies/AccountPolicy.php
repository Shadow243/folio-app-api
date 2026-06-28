<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\User;

class AccountPolicy
{
    public function viewAny(User $user, \App\Models\Organisation $organisation): bool
    {
        return $organisation->hasMember($user);
    }

    public function view(User $user, Account $account): bool
    {
        return $account->organisation->hasMember($user);
    }

    public function create(User $user, \App\Models\Organisation $organisation): bool
    {
        return $organisation->isAdmin($user);
    }

    public function update(User $user, Account $account): bool
    {
        return $account->organisation->isAdmin($user);
    }

    public function delete(User $user, Account $account): bool
    {
        return $account->organisation->isAdmin($user);
    }
}
