<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Enums\TransactionStatus;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TransactionServiceInterface
{
    /** @param array<string, mixed> $data */
    public function submit(Organisation $organisation, User $submitter, array $data): Transaction;

    public function approve(Transaction $transaction, User $approver): Transaction;

    public function reject(Transaction $transaction, User $rejector, ?string $reason = null): Transaction;

    /** @return LengthAwarePaginator<Transaction> */
    public function list(
        Organisation $organisation,
        ?string $accountId = null,
        ?TransactionStatus $status = null,
        int $perPage = 20,
        ?string $projectId = null,
    ): LengthAwarePaginator;

    /** @return Collection<int, Transaction> */
    public function pendingApprovals(Organisation $organisation): Collection;
}
