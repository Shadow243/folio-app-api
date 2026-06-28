<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\User;

class TwoFactorChallengeAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    /** @return array{user: User, token: string} */
    public function execute(User $user, string $code): array
    {
        return $this->authService->twoFactorChallenge($user, $code);
    }
}
