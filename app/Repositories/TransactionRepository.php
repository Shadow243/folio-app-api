<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\TransactionRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\Account\InsufficientBalanceException;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\BudgetAlertNotification;
use App\Notifications\TransactionApprovedNotification;
use App\Notifications\TransactionRejectedNotification;
use App\Services\ExpoPushService;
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
        ?string $projectId = null,
    ): LengthAwarePaginator {
        return Transaction::with(['account', 'submittedBy'])
            ->where('organisation_id', $organisation->id)
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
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
                'status' => TransactionStatus::Approved,
                'approved_by' => $approver->id,
            ]);

            $this->applyToBalance($transaction);
        });

        $fresh = $transaction->fresh(['account']);

        $push = app(ExpoPushService::class);

        // Notifier le soumetteur que sa transaction est approuvée
        $submitter = User::find($transaction->submitted_by);
        if ($submitter && $submitter->id !== $approver->id) {
            $submitter->notify(new TransactionApprovedNotification($fresh, $approver));
            $push->sendToUser(
                $submitter,
                '✅ Transaction approuvée',
                "{$approver->full_name} a approuvé votre {$fresh->type->label()} de ".
                number_format($fresh->amount / 100, 0, '.', ' ')." {$fresh->currency}",
                ['type' => 'transaction_approved', 'transaction_id' => $fresh->id]
            );
        }

        // Notifier tous les membres de l'organisation
        $this->notifyOrgMembers($fresh, $approver, new TransactionApprovedNotification($fresh, $approver));

        // Vérifier les budgets après chaque dépense approuvée
        if ($fresh->type->value === 'expense' && $fresh->category) {
            $this->checkBudgetAlerts($fresh, $approver);
        }

        return $fresh;
    }

    public function reject(Transaction $transaction, User $rejector, ?string $reason = null): Transaction
    {
        $transaction->update([
            'status' => TransactionStatus::Rejected,
            'rejected_by' => $rejector->id,
            'rejection_reason' => $reason,
        ]);

        $fresh = $transaction->fresh(['account']);

        $push = app(ExpoPushService::class);

        // Notifier le soumetteur
        $submitter = User::find($transaction->submitted_by);
        if ($submitter && $submitter->id !== $rejector->id) {
            $submitter->notify(new TransactionRejectedNotification($fresh, $rejector));
            $push->sendToUser(
                $submitter,
                '❌ Transaction rejetée',
                "{$rejector->full_name} a rejeté votre {$fresh->type->label()}".
                ($fresh->rejection_reason ? " : {$fresh->rejection_reason}" : ''),
                ['type' => 'transaction_rejected', 'transaction_id' => $fresh->id]
            );
        }

        return $fresh;
    }

    private function checkBudgetAlerts(Transaction $transaction, User $actor): void
    {
        $budgets = Budget::where('organisation_id', $transaction->organisation_id)
            ->where('category', $transaction->category)
            ->where('is_active', true)
            ->get();

        foreach ($budgets as $budget) {
            $dates = $budget->period->dates(
                $budget->start_date?->toDateString(),
                $budget->end_date?->toDateString(),
            );

            $spent = (int) Transaction::where('organisation_id', $budget->organisation_id)
                ->where('type', TransactionType::Expense->value)
                ->where('status', TransactionStatus::Approved->value)
                ->where('category', $budget->category)
                ->whereBetween('transacted_at', [$dates['start'], $dates['end']])
                ->sum('amount');

            $exceeded = $spent > $budget->amount;
            $nearLimit = ! $exceeded && $budget->amount > 0 &&
                         (int) min(100, round(($spent / $budget->amount) * 100)) >= $budget->alert_threshold;

            if ($exceeded || $nearLimit) {
                $org = Organisation::find($transaction->organisation_id);
                $admins = $org?->users()->wherePivot('role', 'admin')->get() ?? collect();
                $push = app(ExpoPushService::class);
                $admins->each(fn (User $a) => $a->notify(new BudgetAlertNotification($budget, $spent, $exceeded)));
                $push->sendToUsers(
                    $admins,
                    $exceeded ? '⚠️ Budget dépassé !' : '⚡ Budget proche de la limite',
                    $exceeded
                        ? "Budget \"{$budget->name}\" dépassé de ".number_format(($spent - $budget->amount) / 100, 0, '.', ' ')." {$budget->currency}"
                        : "Budget \"{$budget->name}\" à ".(int) round(($spent / $budget->amount) * 100).'%',
                    ['type' => $exceeded ? 'budget_exceeded' : 'budget_alert', 'budget_id' => $budget->id]
                );
            }
        }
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
            TransactionType::Income => $account->credit($transaction->amount),

            TransactionType::Expense => (function () use ($account, $transaction): void {
                if (! $account->hasSufficientBalance($transaction->amount)) {
                    throw new InsufficientBalanceException;
                }
                $account->debit($transaction->amount);
            })(),

            TransactionType::Transfer => (function () use ($account, $transaction): void {
                if (! $account->hasSufficientBalance($transaction->amount)) {
                    throw new InsufficientBalanceException;
                }
                $account->debit($transaction->amount);

                $toAccount = Account::lockForUpdate()->findOrFail($transaction->to_account_id);
                $toAccount->credit($transaction->amount);
            })(),
        };
    }
}
