<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasUuid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'first_name', 'last_name', 'email', 'phone',
    'password', 'locale', 'avatar', 'is_active',
    'email_otp_code', 'email_otp_expires_at', 'email_verified_at',
    'two_factor_secret', 'two_factor_confirmed_at', 'last_login_at',
])]
#[Hidden([
    'password', 'remember_token',
    'two_factor_secret', 'email_otp_code',
])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuid, Notifiable;

    public function preferredLocale(): string
    {
        return $this->locale ?? 'fr';
    }

    public function organisations(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class)
            ->using(OrganisationUser::class)
            ->withPivot([
                'role', 'joined_at', 'invited_by',
                'can_submit_transactions', 'transaction_limit',
            ])
            ->withTimestamps()
            ->as('membership');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'email_otp_expires_at'    => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at'           => 'datetime',
            'password'                => 'hashed',
            'is_active'               => 'boolean',
            'two_factor_secret'       => 'encrypted',
        ];
    }
}
