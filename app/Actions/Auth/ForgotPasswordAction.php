<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;

class ForgotPasswordAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    public function execute(string $email): void
    {
        $this->authService->sendPasswordResetCode($email);
    }
}
