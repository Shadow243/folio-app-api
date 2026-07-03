<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\TransactionRepositoryInterface;
use App\Contracts\Services\TransactionServiceInterface;
use App\Enums\TransactionStatus;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\TransactionSubmittedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TransactionService implements TransactionServiceInterface
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
    ) {}

    /** @param array<string, mixed> $data */
    public function submit(Organisation $organisation, User $submitter, array $data): Transaction
    {
        // Déterminer le statut initial selon le rôle du soumetteur
        $status = $this->resolveInitialStatus($organisation, $submitter, (int) $data['amount']);

        $transaction = $this->repository->create([
            'organisation_id' => $organisation->id,
            'account_id' => $data['account_id'],
            'to_account_id' => $data['to_account_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'type' => $data['type'],
            'status' => $status,
            'amount' => (int) $data['amount'],
            'currency' => $data['currency'],
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'reference' => $data['reference'] ?? ('TXN-'.strtoupper(Str::random(8))),
            'submitted_by' => $submitter->id,
            'transacted_at' => $data['transacted_at'] ?? now(),
        ]);

        // Si auto-approuvé, appliquer immédiatement au solde
        if ($status === TransactionStatus::Approved) {
            $this->repository->approve($transaction, $submitter);
        }

        $fresh = $transaction->fresh(['account']);

        $push = app(ExpoPushService::class);

        // Notifier tous les membres (admins en priorité pour validation)
        $members = $organisation->users()->where('users.id', '!=', $submitter->id)->get();
        $members->each(fn (User $member) => $member->notify(
            new TransactionSubmittedNotification($fresh, $submitter)
        ));

        // Push seulement aux admins pour les transactions pending
        if ($status->isPending()) {
            $admins = $organisation->users()
                ->wherePivot('role', 'admin')
                ->where('users.id', '!=', $submitter->id)
                ->get();
            $push->sendToUsers(
                $admins,
                '⏳ Transaction en attente',
                "{$submitter->full_name} a soumis un {$fresh->type->label()} de ".
                number_format($fresh->amount / 100, 0, '.', ' ')." {$fresh->currency} — validation requise",
                ['type' => 'transaction_pending', 'transaction_id' => $fresh->id, 'organisation_id' => $organisation->id]
            );
        } else {
            // Auto-approuvé → notifier les membres
            $push->sendToUsers(
                $members,
                '💰 Nouvelle transaction',
                "{$submitter->full_name} a enregistré un {$fresh->type->label()} de ".
                number_format($fresh->amount / 100, 0, '.', ' ')." {$fresh->currency}",
                ['type' => 'transaction_approved', 'transaction_id' => $fresh->id]
            );
        }

        return $fresh;
    }

    public function approve(Transaction $transaction, User $approver): Transaction
    {
        return $this->repository->approve($transaction, $approver);
    }

    public function reject(Transaction $transaction, User $rejector, ?string $reason = null): Transaction
    {
        return $this->repository->reject($transaction, $rejector, $reason);
    }

    /** @return LengthAwarePaginator<Transaction> */
    public function list(
        Organisation $organisation,
        ?string $accountId = null,
        ?TransactionStatus $status = null,
        int $perPage = 20,
        ?string $projectId = null,
    ): LengthAwarePaginator {
        return $this->repository->forOrganisation($organisation, $accountId, $status, $perPage, $projectId);
    }

    /** @return Collection<int, Transaction> */
    public function pendingApprovals(Organisation $organisation): Collection
    {
        return $this->repository->pendingForOrganisation($organisation);
    }

    private function resolveInitialStatus(Organisation $organisation, User $submitter, int $amount): TransactionStatus
    {
        // Vérifier le rôle de l'utilisateur dans l'organisation
        $membership = $organisation->getMembership($submitter);

        if ($membership === null) {
            return TransactionStatus::PendingApproval;
        }

        $isAdmin = $membership->role?->value === 'admin';

        // L'admin est toujours auto-approuvé
        if ($isAdmin) {
            return TransactionStatus::Approved;
        }

        // Membre avec permission de soumettre
        $canSubmit = (bool) ($membership->can_submit_transactions ?? false);
        $limit = (int) ($membership->transaction_limit ?? 0);

        if ($canSubmit && ($limit === 0 || $amount <= $limit)) {
            // Dans la limite → approuvé directement (ou mettre en pending selon la config)
            // Ici on met en pending pour que l'admin valide quand même
            return TransactionStatus::PendingApproval;
        }

        return TransactionStatus::PendingApproval;
    }
}
