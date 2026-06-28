<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;

class OrganisationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Organisation $organisation): bool
    {
        return $organisation->hasMember($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Organisation $organisation): bool
    {
        return $organisation->isAdmin($user);
    }

    public function delete(User $user, Organisation $organisation): bool
    {
        return $organisation->isAdmin($user);
    }

    public function inviteMember(User $user, Organisation $organisation): bool
    {
        return $organisation->isAdmin($user);
    }

    public function manageMember(User $user, Organisation $organisation): bool
    {
        return $organisation->isAdmin($user);
    }

    public function leave(User $user, Organisation $organisation): bool
    {
        return $organisation->hasMember($user);
    }
}
