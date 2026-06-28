<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $code) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('notifications.otp_subject', ['app' => config('app.name')]))
            ->greeting(__('notifications.otp_greeting', ['name' => $notifiable->first_name]))
            ->line(__('notifications.otp_intro'))
            ->line("**{$this->code}**")
            ->line(__('notifications.otp_expiry'))
            ->line(__('notifications.otp_ignore'));
    }
}
