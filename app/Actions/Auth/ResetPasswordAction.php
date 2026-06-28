<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;

class ResetPasswordAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    public function execute(string $email, string $code, string $password): void
    {
        $this->authService->resetPassword($email, $code, $password);
    }
}
