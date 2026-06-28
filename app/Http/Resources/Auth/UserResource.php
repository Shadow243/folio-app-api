<?php

declare(strict_types=1);

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'first_name'          => $this->first_name,
            'last_name'           => $this->last_name,
            'full_name'           => $this->full_name,
            'email'               => $this->email,
            'phone'               => $this->phone,
            'locale'              => $this->locale,
            'avatar'              => $this->avatar ? Storage::disk('public')->url($this->avatar) : null,
            'is_active'           => $this->is_active,
            'email_verified_at'   => $this->email_verified_at?->toISOString(),
            'two_factor_enabled'  => $this->hasTwoFactorEnabled(),
            'last_login_at'       => $this->last_login_at?->toISOString(),
            'roles'               => $this->getRoleNames(),
            'created_at'          => $this->created_at?->toISOString(),
        ];
    }
}
