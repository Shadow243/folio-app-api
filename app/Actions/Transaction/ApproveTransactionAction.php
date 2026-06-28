<?php

declare(strict_types=1);

namespace App\Actions\Transaction;

use App\Contracts\Services\TransactionServiceInterface;
use App\Models\Transaction;
use App\Models\User;

class ApproveTransactionAction
{
    public function __construct(private readonly TransactionServiceInterface $service) {}

    public function execute(Transaction $transaction, User $approver): Transaction
    {
        return $this->service->approve($transaction, $approver);
    }
}
