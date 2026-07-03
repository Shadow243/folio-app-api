<?php

declare(strict_types=1);

namespace App\Http\Resources\Budget;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $spent = (int) ($this->spent ?? 0);
        $pct = $this->progressPercent($spent);
        $over = $this->isOverBudget($spent);
        $near = $this->isNearLimit($spent);

        return [
            'id' => $this->id,
            'organisation_id' => $this->organisation_id,
            'name' => $this->name,
            'category' => $this->category,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'period' => $this->period->value,
            'period_label' => $this->period->label(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_active' => $this->is_active,
            'alert_threshold' => $this->alert_threshold,
            'description' => $this->description,
            // Calculé
            'spent' => $spent,
            'remaining' => max(0, $this->amount - $spent),
            'progress_percent' => $pct,
            'is_over_budget' => $over,
            'is_near_limit' => $near,
            'status' => $over ? 'over' : ($near ? 'warning' : 'safe'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
