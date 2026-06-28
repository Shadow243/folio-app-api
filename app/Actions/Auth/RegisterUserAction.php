<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\User;

class RegisterUserAction
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    /** @return array{user: User, token: string} */
    public function execute(array $data): array
    {
        return $this->authService->register($data);
    }
}
