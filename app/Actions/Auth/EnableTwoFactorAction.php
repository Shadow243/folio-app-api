<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\User;

class EnableTwoFactorAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    /** @return array{secret: string, qr_code_url: string} */
    public function execute(User $user): array
    {
        return $this->authService->enableTwoFactor($user);
    }
}
