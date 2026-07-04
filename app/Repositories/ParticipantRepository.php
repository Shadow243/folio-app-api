<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\ParticipantRepositoryInterface;
use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Events\Chat\ConversationCreated;
use App\Events\Chat\ParticipantUpdated;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use App\Notifications\ConversationInvitedNotification;
use App\Support\Broadcaster;
use Illuminate\Support\Collection;

class ParticipantRepository implements ParticipantRepositoryInterface
{
    /**
     * @param  list<string>  $userIds
     * @return Collection<int, ConversationParticipant>
     */
    public function addParticipants(Conversation $conversation, User $inviter, array $userIds): Collection
    {
        $participants = collect($userIds)->map(function (string $userId) use ($conversation, $inviter) {
            $participant = ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
                'role' => ParticipantRole::Member,
                'invitation_status' => InvitationStatus::Invited,
                'invited_by' => $inviter->id,
                'invited_at' => now(),
            ]);

            $participant->load('user');
            $participant->user?->notify(new ConversationInvitedNotification($conversation, $inviter));

            Broadcaster::emit(new ParticipantUpdated($participant, 'invited'));

            return $participant;
        });

        Broadcaster::emit(new ConversationCreated($conversation, $userIds));

        return $participants;
    }

    public function findOrFail(string $id): ConversationParticipant
    {
        return ConversationParticipant::with(['conversation', 'user'])->findOrFail($id);
    }

    /** @return Collection<int, ConversationParticipant> */
    public function forConversation(Conversation $conversation): Collection
    {
        return ConversationParticipant::where('conversation_id', $conversation->id)
            ->with('user')
            ->get();
    }

    public function accept(ConversationParticipant $participant): ConversationParticipant
    {
        $participant->update([
            'invitation_status' => InvitationStatus::Active,
            'joined_at' => now(),
        ]);

        $fresh = $participant->fresh('user');
        Broadcaster::emit(new ParticipantUpdated($fresh, 'joined'));

        return $fresh;
    }

    public function decline(ConversationParticipant $participant): ConversationParticipant
    {
        $participant->update([
            'invitation_status' => InvitationStatus::Left,
            'left_at' => now(),
        ]);

        $fresh = $participant->fresh('user');
        Broadcaster::emit(new ParticipantUpdated($fresh, 'declined'));

        return $fresh;
    }

    public function remove(ConversationParticipant $participant): void
    {
        $participant->update([
            'invitation_status' => InvitationStatus::Left,
            'left_at' => now(),
        ]);

        Broadcaster::emit(new ParticipantUpdated($participant->fresh('user'), 'removed'));
    }

    public function leave(ConversationParticipant $participant): void
    {
        $participant->update([
            'invitation_status' => InvitationStatus::Left,
            'left_at' => now(),
        ]);

        Broadcaster::emit(new ParticipantUpdated($participant->fresh('user'), 'left'));
    }

    /** @return Collection<int, ConversationParticipant> */
    public function myInvitations(User $user): Collection
    {
        return ConversationParticipant::where('user_id', $user->id)
            ->where('invitation_status', InvitationStatus::Invited)
            ->with(['conversation.contributionGroup', 'conversation.project', 'invitedBy'])
            ->get();
    }
}
