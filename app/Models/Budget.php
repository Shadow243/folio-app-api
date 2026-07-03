<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BudgetPeriod;
use App\Traits\Auditable;
use App\Traits\BelongsToOrganisation;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'organisation_id', 'name', 'category', 'amount', 'currency',
    'period', 'start_date', 'end_date', 'is_active', 'description',
    'alert_threshold',
])]
class Budget extends Model
{
    use Auditable, BelongsToOrganisation, HasUuid;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'period' => BudgetPeriod::class,
            'amount' => 'integer',
            'is_active' => 'boolean',
            'alert_threshold' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function progressPercent(int $spent): int
    {
        if ($this->amount === 0) {
            return 0;
        }

        return (int) min(100, round(($spent / $this->amount) * 100));
    }

    public function isOverBudget(int $spent): bool
    {
        return $spent > $this->amount;
    }

    public function isNearLimit(int $spent): bool
    {
        return $this->progressPercent($spent) >= $this->alert_threshold;
    }
}
