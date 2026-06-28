<?php

declare(strict_types=1);

namespace App\Actions\Transaction;

use App\Contracts\Services\TransactionServiceInterface;
use App\Models\Transaction;
use App\Models\User;

class RejectTransactionAction
{
    public function __construct(private readonly TransactionServiceInterface $service) {}

    public function execute(Transaction $transaction, User $rejector, ?string $reason = null): Transaction
    {
        return $this->service->reject($transaction, $rejector, $reason);
    }
}
