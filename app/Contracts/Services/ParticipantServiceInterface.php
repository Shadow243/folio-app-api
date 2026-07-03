<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

interface ParticipantServiceInterface
{
    /**
     * @param  list<string>  $userIds
     * @return Collection<int, ConversationParticipant>
     */
    public function invite(User $inviter, Conversation $conversation, array $userIds): Collection;

    public function accept(User $user, ConversationParticipant $participant): ConversationParticipant;

    public function decline(User $user, ConversationParticipant $participant): ConversationParticipant;

    public function remove(User $actor, Conversation $conversation, User $target): void;

    public function leave(User $user, Conversation $conversation): void;

    /** @return Collection<int, ConversationParticipant> */
    public function myInvitations(User $user): Collection;

    /** @return Collection<int, ConversationParticipant> */
    public function list(Conversation $conversation): Collection;
}
