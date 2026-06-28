<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountType;
use App\Traits\Auditable;
use App\Traits\BelongsToOrganisation;
use App\Traits\HasBalance;
use App\Traits\HasUuid;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organisation_id', 'name', 'type', 'currency',
    'balance', 'initial_balance', 'icon', 'color',
    'description', 'is_active',
])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use Auditable, BelongsToOrganisation, HasBalance, HasFactory, HasUuid;

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type'            => AccountType::class,
            'balance'         => 'integer',
            'initial_balance' => 'integer',
            'is_active'       => 'boolean',
        ];
    }
}
