<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\ParticipantRepositoryInterface;
use App\Contracts\Services\ParticipantServiceInterface;
use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

class ParticipantService implements ParticipantServiceInterface
{
    public function __construct(
        private readonly ParticipantRepositoryInterface $repository,
    ) {}

    /**
     * @param  list<string>  $userIds
     * @return Collection<int, ConversationParticipant>
     */
    public function invite(User $inviter, Conversation $conversation, array $userIds): Collection
    {
        $this->assertActiveParticipant($conversation, $inviter);

        $existingUserIds = ConversationParticipant::where('conversation_id', $conversation->id)
            ->whereIn('user_id', $userIds)
            ->pluck('user_id')
            ->all();

        $newUserIds = array_values(array_diff($userIds, $existingUserIds));

        abort_if($newUserIds === [], 422, 'Ces utilisateurs sont déjà dans la conversation.');

        return $this->repository->addParticipants($conversation, $inviter, $newUserIds);
    }

    public function accept(User $user, ConversationParticipant $participant): ConversationParticipant
    {
        abort_unless($participant->user_id === $user->id, 403);
        abort_unless($participant->invitation_status === InvitationStatus::Invited, 422, 'Cette invitation a déjà été traitée.');

        return $this->repository->accept($participant);
    }

    public function decline(User $user, ConversationParticipant $participant): ConversationParticipant
    {
        abort_unless($participant->user_id === $user->id, 403);
        abort_unless($participant->invitation_status === InvitationStatus::Invited, 422, 'Cette invitation a déjà été traitée.');

        return $this->repository->decline($participant);
    }

    public function remove(User $actor, Conversation $conversation, User $target): void
    {
        $this->assertOwner($conversation, $actor);

        $participant = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $target->id)
            ->firstOrFail();

        $this->repository->remove($participant);
    }

    public function leave(User $user, Conversation $conversation): void
    {
        $participant = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->repository->leave($participant);
    }

    /** @return Collection<int, ConversationParticipant> */
    public function myInvitations(User $user): Collection
    {
        return $this->repository->myInvitations($user);
    }

    /** @return Collection<int, ConversationParticipant> */
    public function list(Conversation $conversation): Collection
    {
        return $this->repository->forConversation($conversation);
    }

    private function assertActiveParticipant(Conversation $conversation, User $user): void
    {
        $isParticipant = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where('invitation_status', InvitationStatus::Active)
            ->exists();

        abort_unless($isParticipant, 403, 'Vous ne faites pas partie de cette conversation.');
    }

    private function assertOwner(Conversation $conversation, User $user): void
    {
        $isOwner = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where('invitation_status', InvitationStatus::Active)
            ->where('role', ParticipantRole::Owner)
            ->exists();

        abort_unless($isOwner, 403, 'Seul le créateur de la conversation peut effectuer cette action.');
    }
}
