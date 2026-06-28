<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Contracts\Services\AccountServiceInterface;
use App\Models\Organisation;
use Illuminate\Support\Collection;

class ListOrganisationAccountsAction
{
    public function __construct(private readonly AccountServiceInterface $service) {}

    /** @return Collection<int, \App\Models\Account> */
    public function execute(Organisation $organisation): Collection
    {
        return $this->service->listForOrganisation($organisation);
    }
}
