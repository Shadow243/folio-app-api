<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationUser;
use App\Models\User;

class InviteMemberAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(
        Organisation $organisation,
        string $email,
        OrganisationRole $role,
        User $invitedBy,
    ): OrganisationUser {
        return $this->service->inviteMember($organisation, $email, $role, $invitedBy);
    }
}
