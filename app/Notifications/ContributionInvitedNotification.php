<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ContributionGroup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ContributionInvitedNotification extends Notification implements ShouldBroadcast, ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ContributionGroup $group) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'contribution_invited',
            'group_id' => $this->group->id,
            'group_name' => $this->group->name,
            'group_type' => $this->group->type->label(),
            'amount' => $this->group->amount,
            'currency' => $this->group->currency,
            'period' => $this->group->period->label(),
            'message' => "Vous avez été invité à rejoindre le groupe \"{$this->group->name}\".",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
