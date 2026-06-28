<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\User;

class ResendEmailOtpAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    public function execute(User $user): void
    {
        $this->authService->resendEmailOtp($user);
    }
}
