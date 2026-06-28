<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\User;

interface AuthServiceInterface
{
    /** @return array{user: User, token: string} */
    public function register(array $data): array;

    public function verifyEmail(User $user, string $code): void;

    public function resendEmailOtp(User $user): void;

    /** @return array{user: User, token: string} */
    public function login(string $email, string $password): array;

    public function logout(User $user): void;

    /** @return array{secret: string, qr_code_url: string} */
    public function enableTwoFactor(User $user): array;

    public function confirmTwoFactor(User $user, string $code): void;

    public function disableTwoFactor(User $user, string $code): void;

    /** @return array{user: User, token: string} */
    public function twoFactorChallenge(User $user, string $code): array;

    public function sendPasswordResetCode(string $email): void;

    public function resetPassword(string $email, string $code, string $password): void;
}
