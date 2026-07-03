<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class BudgetService
{
    /** @return Collection<int, Budget> */
    public function listForOrganisation(Organisation $organisation, bool $activeOnly = true): Collection
    {
        $budgets = Budget::where('organisation_id', $organisation->id)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('category')
            ->get();

        // Calculer le montant dépensé pour chaque budget
        return $budgets->each(function (Budget $budget): void {
            $dates = $budget->period->dates(
                $budget->start_date?->toDateString(),
                $budget->end_date?->toDateString(),
            );

            $budget->spent = (int) Transaction::query()
                ->where('organisation_id', $budget->organisation_id)
                ->where('type', TransactionType::Expense->value)
                ->where('status', TransactionStatus::Approved->value)
                ->where('category', $budget->category)
                ->whereBetween('transacted_at', [$dates['start'], $dates['end']])
                ->sum('amount');
        });
    }

    /** @param array<string, mixed> $data */
    public function create(Organisation $organisation, User $creator, array $data): Budget
    {
        $budget = Budget::create(array_merge($data, [
            'organisation_id' => $organisation->id,
            'alert_threshold' => $data['alert_threshold'] ?? 80,
        ]));

        // Calculer le spent initial
        $budget->spent = $this->computeSpent($budget);

        return $budget;
    }

    /** @param array<string, mixed> $data */
    public function update(Budget $budget, array $data): Budget
    {
        $budget->update($data);
        $fresh = $budget->fresh();
        $fresh->spent = $this->computeSpent($fresh);

        return $fresh;
    }

    public function delete(Budget $budget): void
    {
        $budget->delete();
    }

    private function computeSpent(Budget $budget): int
    {
        $dates = $budget->period->dates(
            $budget->start_date?->toDateString(),
            $budget->end_date?->toDateString(),
        );

        return (int) Transaction::query()
            ->where('organisation_id', $budget->organisation_id)
            ->where('type', TransactionType::Expense->value)
            ->where('status', TransactionStatus::Approved->value)
            ->where('category', $budget->category)
            ->whereBetween('transacted_at', [$dates['start'], $dates['end']])
            ->sum('amount');
    }
}
