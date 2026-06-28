<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;

class UpdateMemberRoleAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(Organisation $organisation, User $member, OrganisationRole $role): void
    {
        $this->service->updateMemberRole($organisation, $member, $role);
    }
}
