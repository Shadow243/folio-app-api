<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\Organisation;

class DeleteOrganisationAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(Organisation $organisation): void
    {
        $this->service->delete($organisation);
    }
}
