<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrganisationRole;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Table(incrementing: true)]
class OrganisationUser extends Pivot
{
    public $timestamps = true;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'role'                     => OrganisationRole::class,
            'joined_at'                => 'datetime',
            'can_submit_transactions'  => 'boolean',
        ];
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function canWriteTransactions(): bool
    {
        return $this->role->canWrite() || $this->can_submit_transactions;
    }

    public function isWithinTransactionLimit(int $amountInCents): bool
    {
        return $this->transaction_limit === 0 || $amountInCents <= $this->transaction_limit;
    }
}
