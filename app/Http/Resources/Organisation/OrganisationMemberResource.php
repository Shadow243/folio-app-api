<?php

declare(strict_types=1);

namespace App\Http\Resources\Organisation;

use App\Http\Resources\Auth\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganisationMemberResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'user'                    => new UserResource($this->resource),
            'role'                    => $this->membership->role->value,
            'role_label'              => $this->membership->role->label(),
            'can_write'               => $this->membership->role->canWrite(),
            'can_manage_members'      => $this->membership->role->canManageMembers(),
            'can_submit_transactions' => $this->membership->can_submit_transactions,
            'transaction_limit'       => $this->membership->transaction_limit,
            'joined_at'               => $this->membership->joined_at?->toISOString(),
        ];
    }
}
