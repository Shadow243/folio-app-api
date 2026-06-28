<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class ListUserOrganisationsAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    /** @return Collection<int, \App\Models\Organisation> */
    public function execute(User $user): Collection
    {
        return $this->service->listForUser($user);
    }
}
