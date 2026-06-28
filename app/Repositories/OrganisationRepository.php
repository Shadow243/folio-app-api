<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\OrganisationRepositoryInterface;
use App\Enums\OrganisationRole;
use App\Exceptions\Organisation\OrganisationNotFoundException;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrganisationRepository implements OrganisationRepositoryInterface
{
    public function findOrFail(string $id): Organisation
    {
        return Organisation::findOr($id, fn () => throw new OrganisationNotFoundException());
    }

    /** @return Collection<int, Organisation> */
    public function forUser(User $user): Collection
    {
        return Organisation::whereHas('users', fn ($q) => $q->where('user_id', $user->id))
            ->withCount('users as members_count')
            ->orderByDesc('created_at')
            ->get();
    }

    public function create(array $data, User $creator): Organisation
    {
        return DB::transaction(function () use ($data, $creator): Organisation {
            /** @var Organisation $organisation */
            $organisation = Organisation::create(array_merge($data, [
                'created_by' => $creator->id,
            ]));

            $organisation->users()->attach($creator->id, [
                'role'      => OrganisationRole::Admin->value,
                'joined_at' => now(),
            ]);

            return $organisation;
        });
    }

    public function update(Organisation $organisation, array $data): Organisation
    {
        $organisation->update($data);

        return $organisation->fresh();
    }

    public function delete(Organisation $organisation): void
    {
        $organisation->delete();
    }

    public function getMembership(Organisation $organisation, User $user): ?OrganisationUser
    {
        /** @var User|null $member */
        $member = $organisation->users()
            ->wherePivot('user_id', $user->id)
            ->first();

        return $member?->membership;
    }

    public function addMember(
        Organisation $organisation,
        User $user,
        OrganisationRole $role,
        ?User $invitedBy = null,
    ): OrganisationUser {
        $organisation->users()->attach($user->id, [
            'role'       => $role->value,
            'joined_at'  => now(),
            'invited_by' => $invitedBy?->id,
        ]);

        return $this->getMembership($organisation, $user);
    }

    public function updateMembership(OrganisationUser $membership, array $data): void
    {
        $membership->update($data);
    }

    public function removeMember(Organisation $organisation, User $user): void
    {
        $organisation->users()->detach($user->id);
    }

    /** @return Collection<int, User> */
    public function getMembers(Organisation $organisation): Collection
    {
        return $organisation->users()
            ->orderByPivot('joined_at')
            ->get();
    }

    public function adminCount(Organisation $organisation): int
    {
        return $organisation->users()
            ->wherePivot('role', OrganisationRole::Admin->value)
            ->count();
    }
}
