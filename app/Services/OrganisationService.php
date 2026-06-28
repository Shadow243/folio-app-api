<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\OrganisationRepositoryInterface;
use App\Contracts\Services\OrganisationServiceInterface;
use App\Enums\OrganisationRole;
use App\Events\Organisation\MemberAdded;
use App\Events\Organisation\MemberRemoved;
use App\Events\Organisation\MemberRoleUpdated;
use App\Events\Organisation\OrganisationCreated;
use App\Exceptions\Organisation\AlreadyOrganisationMemberException;
use App\Exceptions\Organisation\CannotRemoveLastAdminException;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Support\Collection;

class OrganisationService implements OrganisationServiceInterface
{
    public function __construct(
        private readonly OrganisationRepositoryInterface $repository,
    ) {}

    public function create(User $creator, array $data): Organisation
    {
        $organisation = $this->repository->create($data, $creator);

        OrganisationCreated::dispatch($organisation, $creator);

        return $organisation;
    }

    public function update(Organisation $organisation, array $data): Organisation
    {
        return $this->repository->update($organisation, $data);
    }

    public function delete(Organisation $organisation): void
    {
        $this->repository->delete($organisation);
    }

    /** @return Collection<int, Organisation> */
    public function listForUser(User $user): Collection
    {
        return $this->repository->forUser($user);
    }

    public function inviteMember(
        Organisation $organisation,
        string $email,
        OrganisationRole $role,
        User $invitedBy,
    ): OrganisationUser {
        $user = User::where('email', $email)->firstOrFail();

        if ($this->repository->getMembership($organisation, $user)) {
            throw new AlreadyOrganisationMemberException();
        }

        $membership = $this->repository->addMember($organisation, $user, $role, $invitedBy);

        MemberAdded::dispatch($organisation, $user, $role, $invitedBy);

        return $membership;
    }

    public function updateMemberRole(
        Organisation $organisation,
        User $member,
        OrganisationRole $newRole,
    ): void {
        $membership = $this->repository->getMembership($organisation, $member);

        // Empêcher de retirer le dernier admin
        if (
            $membership?->role === OrganisationRole::Admin
            && $newRole !== OrganisationRole::Admin
            && $this->repository->adminCount($organisation) <= 1
        ) {
            throw new CannotRemoveLastAdminException();
        }

        $this->repository->updateMembership($membership, ['role' => $newRole->value]);

        MemberRoleUpdated::dispatch($organisation, $member, $newRole);
    }

    public function updateMemberPermissions(
        Organisation $organisation,
        User $member,
        bool $canSubmitTransactions,
        int $transactionLimit,
    ): void {
        $membership = $this->repository->getMembership($organisation, $member);

        $this->repository->updateMembership($membership, [
            'can_submit_transactions' => $canSubmitTransactions,
            'transaction_limit'       => $transactionLimit,
        ]);
    }

    public function removeMember(Organisation $organisation, User $member): void
    {
        $membership = $this->repository->getMembership($organisation, $member);

        if (
            $membership?->role === OrganisationRole::Admin
            && $this->repository->adminCount($organisation) <= 1
        ) {
            throw new CannotRemoveLastAdminException();
        }

        $this->repository->removeMember($organisation, $member);

        MemberRemoved::dispatch($organisation, $member);
    }

    public function leave(Organisation $organisation, User $user): void
    {
        $membership = $this->repository->getMembership($organisation, $user);

        if (
            $membership?->role === OrganisationRole::Admin
            && $this->repository->adminCount($organisation) <= 1
        ) {
            throw new CannotRemoveLastAdminException();
        }

        $this->repository->removeMember($organisation, $user);

        MemberRemoved::dispatch($organisation, $user);
    }
}
