<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Support\Collection;

interface OrganisationServiceInterface
{
    public function create(User $creator, array $data): Organisation;

    public function update(Organisation $organisation, array $data): Organisation;

    public function delete(Organisation $organisation): void;

    /** @return Collection<int, Organisation> */
    public function listForUser(User $user): Collection;

    public function inviteMember(
        Organisation $organisation,
        string $email,
        OrganisationRole $role,
        User $invitedBy,
    ): OrganisationUser;

    public function updateMemberRole(
        Organisation $organisation,
        User $member,
        OrganisationRole $newRole,
    ): void;

    public function updateMemberPermissions(
        Organisation $organisation,
        User $member,
        bool $canSubmitTransactions,
        int $transactionLimit,
    ): void;

    public function removeMember(Organisation $organisation, User $member): void;

    public function leave(Organisation $organisation, User $user): void;
}
