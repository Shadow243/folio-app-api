<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToOrganisation;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organisation_id', 'name', 'description', 'target_amount', 'currency',
    'color', 'icon', 'target_date', 'is_active', 'is_completed', 'completed_at',
])]
class Project extends Model
{
    use Auditable, BelongsToOrganisation, HasUuid;

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'is_active' => 'boolean',
            'is_completed' => 'boolean',
            'target_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function progressPercent(int $spent): int
    {
        if ($this->target_amount === 0) {
            return 0;
        }

        return (int) min(100, round(($spent / $this->target_amount) * 100));
    }
}
