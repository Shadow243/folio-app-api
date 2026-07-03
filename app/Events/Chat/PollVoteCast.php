<?php

declare(strict_types=1);

namespace App\Events\Chat;

use App\Http\Resources\Chat\PollResource;
use App\Models\Poll;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PollVoteCast implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Poll $poll,
        public readonly string $conversationId,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->conversationId)];
    }

    public function broadcastAs(): string
    {
        return 'poll.vote.cast';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return (new PollResource($this->poll->loadMissing('options.votes')))->resolve();
    }
}
