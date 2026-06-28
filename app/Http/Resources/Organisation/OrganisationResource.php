<?php

declare(strict_types=1);

namespace App\Http\Resources\Organisation;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganisationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'type'           => $this->type->value,
            'type_label'     => $this->type->label(),
            'description'    => $this->description,
            'avatar'         => $this->avatar,
            'locale'         => $this->locale,
            'is_active'      => $this->is_active,
            'members_count'  => $this->whenCounted('users as members_count'),
            'my_role'        => $this->when(
                $user !== null,
                fn () => $this->getMembership($user)?->role?->value,
            ),
            'my_role_label'  => $this->when(
                $user !== null,
                fn () => $this->getMembership($user)?->role?->label(),
            ),
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
