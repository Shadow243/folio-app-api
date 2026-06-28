<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class TransactionRejectedNotification extends Notification implements ShouldBroadcast, ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Transaction $transaction,
        private readonly User $rejector,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type'             => 'transaction_rejected',
            'transaction_id'   => $this->transaction->id,
            'amount'           => $this->transaction->amount,
            'currency'         => $this->transaction->currency,
            'tx_type'          => $this->transaction->type->value,
            'tx_type_label'    => $this->transaction->type->label(),
            'account_name'     => $this->transaction->account?->name,
            'rejector_name'    => $this->rejector->full_name,
            'rejection_reason' => $this->transaction->rejection_reason,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
