<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LoanStatus;
use App\Models\Account;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /** @param array<string, mixed> $data */
    public function create(Organisation $organisation, User $creator, array $data): Loan
    {
        $amount = (int) $data['amount'];

        $loan = Loan::create([
            'organisation_id'  => $organisation->id,
            'direction'        => $data['direction'],
            'contact_name'     => $data['contact_name'],
            'contact_phone'    => $data['contact_phone'] ?? null,
            'amount'           => $amount,
            'amount_remaining' => $amount,
            'currency'         => $data['currency'],
            'account_id'       => $data['account_id'] ?? null,
            'status'           => LoanStatus::Active->value,
            'due_date'         => $data['due_date'] ?? null,
            'description'      => $data['description'] ?? null,
            'loaned_at'        => $data['loaned_at'] ?? now(),
        ]);

        // Débiter/créditer le compte source si spécifié
        if ($loan->account_id) {
            $account = Account::find($loan->account_id);
            if ($account) {
                // borrowed = on reçoit l'argent (crédit), lent = on donne l'argent (débit)
                match ($loan->direction->value) {
                    'borrowed' => $account->credit($amount),
                    'lent'     => $account->debit($amount),
                };
            }
        }

        return $loan->load('account');
    }

    /** @param array<string, mixed> $data */
    public function repay(Loan $loan, User $repayer, array $data): LoanRepayment
    {
        $amount = (int) $data['amount'];

        return DB::transaction(function () use ($loan, $repayer, $data, $amount): LoanRepayment {
            $repayment = LoanRepayment::create([
                'loan_id'        => $loan->id,
                'amount'         => $amount,
                'currency'       => $loan->currency,
                'payment_method' => $data['payment_method'],
                'account_id'     => $data['account_id'] ?? null,
                'description'    => $data['description'] ?? null,
                'created_by'     => $repayer->id,
                'repaid_at'      => $data['repaid_at'] ?? now(),
            ]);

            // Mettre à jour le solde restant du prêt
            $newRemaining = max(0, $loan->amount_remaining - $amount);
            $loan->update([
                'amount_remaining' => $newRemaining,
                'status'           => $newRemaining <= 0 ? LoanStatus::Paid->value : $loan->status->value,
                'paid_at'          => $newRemaining <= 0 ? now() : null,
            ]);

            // Mettre à jour le compte si spécifié
            if ($data['payment_method'] === 'account' && isset($data['account_id'])) {
                $account = Account::find($data['account_id']);
                if ($account) {
                    // borrowed = je rembourse = débit du compte; lent = je reçois = crédit
                    match ($loan->direction->value) {
                        'borrowed' => $account->debit(min($amount, $account->balance)),
                        'lent'     => $account->credit($amount),
                    };
                }
            }

            return $repayment->load('account');
        });
    }

    /** @return LengthAwarePaginator<Loan> */
    public function listForOrganisation(
        Organisation $organisation,
        ?string $direction = null,
        ?string $status = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return Loan::with('account')
            ->withCount('repayments')
            ->where('organisation_id', $organisation->id)
            ->when($direction, fn ($q) => $q->where('direction', $direction))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('loaned_at')
            ->paginate($perPage);
    }

    public function show(Loan $loan): Loan
    {
        return $loan->load(['account', 'repayments.account'])->loadCount('repayments');
    }
}
