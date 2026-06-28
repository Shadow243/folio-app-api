<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\TransactionRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Exceptions\Account\InsufficientBalanceException;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\TransactionApprovedNotification;
use App\Notifications\TransactionRejectedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function findOrFail(string $id): Transaction
    {
        return Transaction::with(['account', 'toAccount', 'submittedBy', 'approvedBy'])->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Transaction
    {
        return Transaction::create($data);
    }

    /** @return LengthAwarePaginator<Transaction> */
    public function forOrganisation(
        Organisation $organisation,
        ?string $accountId = null,
        ?TransactionStatus $status = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return Transaction::with(['account', 'submittedBy'])
            ->where('organisation_id', $organisation->id)
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->orderByDesc('transacted_at')
            ->paginate($perPage);
    }

    /** @return Collection<int, Transaction> */
    public function pendingForOrganisation(Organisation $organisation): Collection
    {
        return Transaction::with(['account', 'submittedBy'])
            ->where('organisation_id', $organisation->id)
            ->where('status', TransactionStatus::PendingApproval->value)
            ->orderBy('created_at')
            ->get();
    }

    public function approve(Transaction $transaction, User $approver): Transaction
    {
        DB::transaction(function () use ($transaction, $approver): void {
            $transaction->update([
                'status'      => TransactionStatus::Approved,
                'approved_by' => $approver->id,
            ]);

            $this->applyToBalance($transaction);
        });

        $fresh = $transaction->fresh(['account']);

        // Notifier le soumetteur que sa transaction est approuvée
        $submitter = User::find($transaction->submitted_by);
        if ($submitter && $submitter->id !== $approver->id) {
            $submitter->notify(new TransactionApprovedNotification($fresh, $approver));
        }

        // Notifier tous les membres de l'organisation
        $this->notifyOrgMembers($fresh, $approver, new TransactionApprovedNotification($fresh, $approver));

        return $fresh;
    }

    public function reject(Transaction $transaction, User $rejector, ?string $reason = null): Transaction
    {
        $transaction->update([
            'status'           => TransactionStatus::Rejected,
            'rejected_by'      => $rejector->id,
            'rejection_reason' => $reason,
        ]);

        $fresh = $transaction->fresh(['account']);

        // Notifier le soumetteur
        $submitter = User::find($transaction->submitted_by);
        if ($submitter && $submitter->id !== $rejector->id) {
            $submitter->notify(new TransactionRejectedNotification($fresh, $rejector));
        }

        return $fresh;
    }

    private function notifyOrgMembers(Transaction $transaction, User $except, mixed $notification): void
    {
        $org = Organisation::find($transaction->organisation_id);
        if (! $org) {
            return;
        }

        $org->users()
            ->where('users.id', '!=', $except->id)
            ->each(fn (User $member) => $member->notify(clone $notification));
    }

    private function applyToBalance(Transaction $transaction): void
    {
        $account = Account::lockForUpdate()->findOrFail($transaction->account_id);

        match ($transaction->type) {
            \App\Enums\TransactionType::Income => $account->credit($transaction->amount),

            \App\Enums\TransactionType::Expense => (function () use ($account, $transaction): void {
                if (! $account->hasSufficientBalance($transaction->amount)) {
                    throw new InsufficientBalanceException();
                }
                $account->debit($transaction->amount);
            })(),

            \App\Enums\TransactionType::Transfer => (function () use ($account, $transaction): void {
                if (! $account->hasSufficientBalance($transaction->amount)) {
                    throw new InsufficientBalanceException();
                }
                $account->debit($transaction->amount);

                $toAccount = Account::lockForUpdate()->findOrFail($transaction->to_account_id);
                $toAccount->credit($transaction->amount);
            })(),
        };
    }
}
