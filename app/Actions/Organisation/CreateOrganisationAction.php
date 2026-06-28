<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\Organisation;
use App\Models\User;

class CreateOrganisationAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(User $creator, array $data): Organisation
    {
        return $this->service->create($creator, $data);
    }
}
