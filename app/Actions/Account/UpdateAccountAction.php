<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Contracts\Services\AccountServiceInterface;
use App\Models\Account;

class UpdateAccountAction
{
    public function __construct(private readonly AccountServiceInterface $service) {}

    public function execute(Account $account, array $data): Account
    {
        return $this->service->update($account, $data);
    }
}
