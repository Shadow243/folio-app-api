<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Contracts\Services\AccountServiceInterface;
use App\Models\Account;

class DeleteAccountAction
{
    public function __construct(private readonly AccountServiceInterface $service) {}

    public function execute(Account $account): void
    {
        $this->service->delete($account);
    }
}
