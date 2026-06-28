<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\Organisation;
use App\Models\User;

class LeaveOrganisationAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(Organisation $organisation, User $user): void
    {
        $this->service->leave($organisation, $user);
    }
}
