<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;

class LoginAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    /** @return array{user: \App\Models\User, token: string} */
    public function execute(string $email, string $password): array
    {
        return $this->authService->login($email, $password);
    }
}
