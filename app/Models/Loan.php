<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use App\Traits\Auditable;
use App\Traits\BelongsToOrganisation;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organisation_id', 'direction', 'contact_name', 'contact_phone',
    'amount', 'amount_remaining', 'currency', 'account_id',
    'status', 'due_date', 'description', 'loaned_at', 'paid_at',
])]
class Loan extends Model
{
    use Auditable, BelongsToOrganisation, HasUuid;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'direction'        => LoanDirection::class,
            'status'           => LoanStatus::class,
            'amount'           => 'integer',
            'amount_remaining' => 'integer',
            'due_date'         => 'date',
            'loaned_at'        => 'datetime',
            'paid_at'          => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function isFullyPaid(): bool
    {
        return $this->amount_remaining <= 0;
    }

    public function progressPercent(): int
    {
        if ($this->amount === 0) {
            return 100;
        }

        $paid = $this->amount - $this->amount_remaining;

        return (int) min(100, round(($paid / $this->amount) * 100));
    }
}
