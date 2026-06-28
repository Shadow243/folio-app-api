<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Contracts\Services\AccountServiceInterface;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\User;

class CreateAccountAction
{
    public function __construct(private readonly AccountServiceInterface $service) {}

    public function execute(Organisation $organisation, User $creator, array $data): Account
    {
        return $this->service->create($organisation, $creator, $data);
    }
}
