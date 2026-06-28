<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Services\AuthServiceInterface;
use App\Events\Auth\UserLoggedIn;
use App\Events\Auth\UserRegistered;
use App\Exceptions\Auth\AccountDisabledException;
use App\Exceptions\Auth\AccountNotVerifiedException;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Exceptions\Auth\InvalidOtpException;
use App\Exceptions\Auth\TwoFactorRequiredException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OTPHP\TOTP;

class AuthService implements AuthServiceInterface
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const TOKEN_ABILITY_FULL = '*';

    private const TOKEN_ABILITY_TWO_FACTOR = 'two-factor-challenge';

    /** @return array{user: User, token: string} */
    public function register(array $data): array
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'email'      => $data['email'],
                'phone'      => $data['phone'] ?? null,
                'password'   => $data['password'],
                'locale'     => $data['locale'] ?? 'fr',
            ]);

            $user->assignRole('member');

            return $user;
        });

        UserRegistered::dispatch($user);

        return [
            'user'  => $user,
            'token' => $user->createToken('api-token', [self::TOKEN_ABILITY_FULL])->plainTextToken,
        ];
    }

    public function verifyEmail(User $user, string $code): void
    {
        if (
            $user->email_otp_code !== $code
            || $user->email_otp_expires_at === null
            || $user->email_otp_expires_at->isPast()
        ) {
            throw new InvalidOtpException();
        }

        $user->update([
            'email_verified_at'   => now(),
            'email_otp_code'      => null,
            'email_otp_expires_at' => null,
        ]);
    }

    public function resendEmailOtp(User $user): void
    {
        $this->sendEmailOtp($user);
    }

    /** @return array{user: User, token: string} */
    public function login(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException();
        }

        if (! $user->is_active) {
            throw new AccountDisabledException();
        }

        if ($user->email_verified_at === null) {
            // Token court-délai pour vérifier l'email (30 min)
            $verificationToken = $user->createToken(
                'email-verification',
                ['email-verification'],
                now()->addMinutes(30),
            )->plainTextToken;

            throw new AccountNotVerifiedException($verificationToken);
        }

        $user->update(['last_login_at' => now()]);

        UserLoggedIn::dispatch($user);

        if ($user->hasTwoFactorEnabled()) {
            $challengeToken = $user->createToken(
                'two-factor-challenge',
                [self::TOKEN_ABILITY_TWO_FACTOR],
                now()->addMinutes(5),
            )->plainTextToken;

            throw new TwoFactorRequiredException($challengeToken);
        }

        return [
            'user'  => $user,
            'token' => $user->createToken('api-token', [self::TOKEN_ABILITY_FULL])->plainTextToken,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    /** @return array{secret: string, qr_code_url: string} */
    public function enableTwoFactor(User $user): array
    {
        $totp = TOTP::create();
        $totp->setLabel($user->email);
        $totp->setIssuer(config('app.name'));

        $user->update(['two_factor_secret' => $totp->getSecret()]);

        return [
            'secret'      => $totp->getSecret(),
            'qr_code_url' => $totp->getProvisioningUri(),
        ];
    }

    public function confirmTwoFactor(User $user, string $code): void
    {
        if (! $this->verifyTotpCode($user, $code)) {
            throw new InvalidOtpException();
        }

        $user->update(['two_factor_confirmed_at' => now()]);
    }

    public function disableTwoFactor(User $user, string $code): void
    {
        if (! $this->verifyTotpCode($user, $code)) {
            throw new InvalidOtpException();
        }

        $user->update([
            'two_factor_secret'       => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    /** @return array{user: User, token: string} */
    public function twoFactorChallenge(User $user, string $code): array
    {
        if (! $this->verifyTotpCode($user, $code)) {
            throw new InvalidOtpException();
        }

        $user->currentAccessToken()->delete();

        return [
            'user'  => $user,
            'token' => $user->createToken('api-token', [self::TOKEN_ABILITY_FULL])->plainTextToken,
        ];
    }

    public function sendPasswordResetCode(string $email): void
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            return; // Silent — ne pas révéler si l'email existe
        }

        $this->sendEmailOtp($user);
    }

    public function resetPassword(string $email, string $code, string $password): void
    {
        $user = User::where('email', $email)->firstOrFail();

        if (
            $user->email_otp_code !== $code
            || $user->email_otp_expires_at === null
            || $user->email_otp_expires_at->isPast()
        ) {
            throw new InvalidOtpException();
        }

        $user->update([
            'password'            => $password,
            'email_otp_code'      => null,
            'email_otp_expires_at' => null,
        ]);

        // Revoke all existing tokens after password reset
        $user->tokens()->delete();
    }

    private function sendEmailOtp(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'email_otp_code'       => $code,
            'email_otp_expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ]);

        $user->notify(new \App\Notifications\Auth\EmailOtpNotification($code));
    }

    private function verifyTotpCode(User $user, string $code): bool
    {
        if (! $user->two_factor_secret) {
            return false;
        }

        $totp = TOTP::create($user->two_factor_secret);

        return $totp->verify($code);
    }
}
