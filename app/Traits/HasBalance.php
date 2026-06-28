<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasBalance
{
    public function initializeHasBalance(): void
    {
        $this->attributes['balance'] ??= 0;
    }

    public function credit(int $amount): void
    {
        $this->increment('balance', $amount);
    }

    public function debit(int $amount): void
    {
        $this->decrement('balance', $amount);
    }

    public function hasSufficientBalance(int $amount): bool
    {
        return $this->balance >= $amount;
    }

    /** Returns balance in major currency unit (e.g. 150000 → 1500.00). */
    public function getFormattedBalanceAttribute(): string
    {
        return number_format($this->balance / 100, 2, '.', ' ');
    }
}
