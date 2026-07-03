<?php

declare(strict_types=1);

namespace App\Events\Chat;

use App\Http\Resources\Chat\ParticipantResource;
use App\Models\ConversationParticipant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ParticipantUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ConversationParticipant $participant,
        public readonly string $action,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->participant->conversation_id)];
    }

    public function broadcastAs(): string
    {
        return 'participant.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'participant' => (new ParticipantResource($this->participant->loadMissing('user')))->resolve(),
            'action' => $this->action,
        ];
    }
}
