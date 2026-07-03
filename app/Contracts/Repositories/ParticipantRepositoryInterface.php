<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

interface ParticipantRepositoryInterface
{
    /**
     * @param  list<string>  $userIds
     * @return Collection<int, ConversationParticipant>
     */
    public function addParticipants(Conversation $conversation, User $inviter, array $userIds): Collection;

    public function findOrFail(string $id): ConversationParticipant;

    /** @return Collection<int, ConversationParticipant> */
    public function forConversation(Conversation $conversation): Collection;

    public function accept(ConversationParticipant $participant): ConversationParticipant;

    public function decline(ConversationParticipant $participant): ConversationParticipant;

    public function remove(ConversationParticipant $participant): void;

    public function leave(ConversationParticipant $participant): void;

    /** @return Collection<int, ConversationParticipant> */
    public function myInvitations(User $user): Collection;
}
