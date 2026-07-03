<?php

declare(strict_types=1);

namespace App\Actions\Transaction;

use App\Contracts\Services\TransactionServiceInterface;
use App\Enums\TransactionStatus;
use App\Models\Organisation;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListTransactionsAction
{
    public function __construct(private readonly TransactionServiceInterface $service) {}

    public function execute(
        Organisation $organisation,
        ?string $accountId = null,
        ?TransactionStatus $status = null,
        ?string $projectId = null,
    ): LengthAwarePaginator {
        return $this->service->list($organisation, $accountId, $status, 20, $projectId);
    }

    /** @return Collection<int, Transaction> */
    public function pending(Organisation $organisation): Collection
    {
        return $this->service->pendingApprovals($organisation);
    }
}
