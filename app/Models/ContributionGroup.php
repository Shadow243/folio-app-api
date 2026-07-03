<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BudgetPeriod;
use App\Enums\ContributionType;
use App\Traits\Auditable;
use App\Traits\BelongsToOrganisation;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organisation_id', 'name', 'type', 'amount', 'currency',
    'period', 'description', 'is_active', 'account_id',
])]
class ContributionGroup extends Model
{
    use Auditable, BelongsToOrganisation, HasUuid;

    protected function casts(): array
    {
        return [
            'type' => ContributionType::class,
            'period' => BudgetPeriod::class,
            'amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(ContributionMember::class, 'group_id')
            ->where('is_active', true)
            ->orderBy('tontine_order');
    }

    public function allMembers(): HasMany
    {
        return $this->hasMany(ContributionMember::class, 'group_id')->orderBy('tontine_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ContributionPayment::class, 'group_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Cycle en cours sous forme de label lisible */
    public function currentCycleLabel(): string
    {
        return match ($this->period) {
            BudgetPeriod::Monthly => now()->format('Y-m'),
            BudgetPeriod::Weekly => 'Sem'.now()->format('W/Y'),
            BudgetPeriod::Annual => now()->format('Y'),
            default => now()->format('Y-m'),
        };
    }
}
