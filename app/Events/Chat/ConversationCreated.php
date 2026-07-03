<?php

declare(strict_types=1);

namespace App\Events\Chat;

use App\Http\Resources\Chat\ConversationResource;
use App\Models\Conversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationCreated implements ShouldBroadcast, ShouldQueue
{
    use Dispatchable, InteractsWithSockets, Queueable, SerializesModels;

    /** @param list<string> $participantUserIds */
    public function __construct(
        public readonly Conversation $conversation,
        public readonly array $participantUserIds,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return collect($this->participantUserIds)
            ->map(fn (string $userId) => new PrivateChannel('App.Models.User.'.$userId))
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'conversation.created';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return (new ConversationResource(
            $this->conversation->loadMissing(['participants.user', 'contributionGroup', 'project'])
        ))->resolve();
    }
}
