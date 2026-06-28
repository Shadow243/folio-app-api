<?php

declare(strict_types=1);

namespace App\Actions\Transaction;

use App\Contracts\Services\TransactionServiceInterface;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;

class SubmitTransactionAction
{
    public function __construct(private readonly TransactionServiceInterface $service) {}

    /** @param array<string, mixed> $data */
    public function execute(Organisation $organisation, User $submitter, array $data): Transaction
    {
        return $this->service->submit($organisation, $submitter, $data);
    }
}
