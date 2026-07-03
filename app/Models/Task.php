<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToOrganisation;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'organisation_id', 'created_by', 'title', 'description',
    'priority', 'category', 'due_date', 'due_time',
    'is_completed', 'completed_at',
    'linked_type', 'linked_id',
])]
class Task extends Model
{
    use BelongsToOrganisation, HasUuid;

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
