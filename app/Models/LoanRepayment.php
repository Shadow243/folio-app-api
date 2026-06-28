<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'loan_id', 'amount', 'currency',
    'payment_method', 'account_id',
    'description', 'created_by', 'repaid_at',
])]
class LoanRepayment extends Model
{
    use HasUuid;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'amount'    => 'integer',
            'repaid_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
