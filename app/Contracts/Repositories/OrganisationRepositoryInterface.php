<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Support\Collection;

interface OrganisationRepositoryInterface
{
    public function findOrFail(string $id): Organisation;

    /** @return Collection<int, Organisation> */
    public function forUser(User $user): Collection;

    public function create(array $data, User $creator): Organisation;

    public function update(Organisation $organisation, array $data): Organisation;

    public function delete(Organisation $organisation): void;

    public function getMembership(Organisation $organisation, User $user): ?OrganisationUser;

    public function addMember(
        Organisation $organisation,
        User $user,
        OrganisationRole $role,
        ?User $invitedBy = null,
    ): OrganisationUser;

    public function updateMembership(OrganisationUser $membership, array $data): void;

    public function removeMember(Organisation $organisation, User $user): void;

    /** @return Collection<int, User> */
    public function getMembers(Organisation $organisation): Collection;

    public function adminCount(Organisation $organisation): int;
}
