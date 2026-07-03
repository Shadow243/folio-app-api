<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'group_id', 'user_id', 'name', 'phone',
    'tontine_order', 'has_received_tontine', 'received_at', 'is_active',
    'invitation_status', 'invited_at', 'joined_at',
])]
class ContributionMember extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'has_received_tontine' => 'boolean',
            'is_active' => 'boolean',
            'received_at' => 'datetime',
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'tontine_order' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ContributionGroup::class, 'group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ContributionPayment::class, 'member_id');
    }

    /** Vrai si ce membre a un compte dans l'application */
    public function hasAccount(): bool
    {
        return $this->user_id !== null;
    }

    /** Nom affiché : préférer le nom de l'utilisateur si disponible */
    public function getDisplayNameAttribute(): string
    {
        return $this->relationLoaded('user') && $this->user
            ? $this->user->full_name
            : $this->name;
    }
}
