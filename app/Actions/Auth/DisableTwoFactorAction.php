<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\User;

class DisableTwoFactorAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    public function execute(User $user, string $code): void
    {
        $this->authService->disableTwoFactor($user, $code);
    }
}
