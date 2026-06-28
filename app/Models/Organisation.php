<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrganisationRole;
use App\Enums\OrganisationType;
use App\Traits\Auditable;
use App\Traits\HasUuid;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'description', 'avatar', 'locale', 'is_active'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use Auditable, HasFactory, HasUuid;

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(OrganisationUser::class)
            ->withPivot([
                'role', 'joined_at', 'invited_by',
                'can_submit_transactions', 'transaction_limit',
            ])
            ->withTimestamps()
            ->as('membership');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasMember(User $user): bool
    {
        return $this->users()->wherePivot('user_id', $user->id)->exists();
    }

    public function getMembership(User $user): ?OrganisationUser
    {
        /** @var OrganisationUser|null */
        return $this->users()
            ->wherePivot('user_id', $user->id)
            ->first()
            ?->membership;
    }

    public function isAdmin(User $user): bool
    {
        return $this->users()
            ->wherePivot('user_id', $user->id)
            ->wherePivot('role', OrganisationRole::Admin->value)
            ->exists();
    }

    public function adminCount(): int
    {
        return $this->users()
            ->wherePivot('role', OrganisationRole::Admin->value)
            ->count();
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type'      => OrganisationType::class,
            'is_active' => 'boolean',
        ];
    }
}
