<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganisation
{
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** Scope to filter records belonging to a specific organisation. */
    public function scopeForOrganisation(Builder $query, string|int $organisationId): Builder
    {
        return $query->where($this->qualifyColumn('organisation_id'), $organisationId);
    }
}
