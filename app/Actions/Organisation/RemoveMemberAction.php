<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\Organisation;
use App\Models\User;

class RemoveMemberAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(Organisation $organisation, User $member): void
    {
        $this->service->removeMember($organisation, $member);
    }
}
