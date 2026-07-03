<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

class InviteParticipantsAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    /**
     * @param  list<string>  $userIds
     * @return Collection<int, ConversationParticipant>
     */
    public function execute(User $inviter, Conversation $conversation, array $userIds): Collection
    {
        return $this->service->invite($inviter, $conversation, $userIds);
    }
}
