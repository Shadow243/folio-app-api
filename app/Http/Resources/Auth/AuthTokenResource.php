<?php

declare(strict_types=1);

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthTokenResource extends JsonResource
{
    public function __construct(
        private readonly string $token,
        private readonly \App\Models\User $user,
    ) {
        parent::__construct($user);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->token,
            'token_type'   => 'Bearer',
            'user'         => new UserResource($this->user),
        ];
    }
}
