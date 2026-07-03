<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\TransactionStatus;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TransactionRepositoryInterface
{
    public function findOrFail(string $id): Transaction;

    /** @param array<string, mixed> $data */
    public function create(array $data): Transaction;

    /** @return LengthAwarePaginator<Transaction> */
    public function forOrganisation(
        Organisation $organisation,
        ?string $accountId = null,
        ?TransactionStatus $status = null,
        int $perPage = 20,
        ?string $projectId = null,
    ): LengthAwarePaginator;

    /** @return Collection<int, Transaction> */
    public function pendingForOrganisation(Organisation $organisation): Collection;

    public function approve(Transaction $transaction, User $approver): Transaction;

    public function reject(Transaction $transaction, User $rejector, ?string $reason = null): Transaction;
}
