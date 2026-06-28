<?php

declare(strict_types=1);

namespace App\Listeners\Auth;

use App\Events\Auth\UserRegistered;
use App\Notifications\Auth\EmailOtpNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

class SendEmailVerificationOtp implements ShouldQueue
{
    public function handle(UserRegistered $event): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $event->user->update([
            'email_otp_code'       => $code,
            'email_otp_expires_at' => now()->addMinutes(10),
        ]);

        $event->user->notify(new EmailOtpNotification($code));
    }
}
