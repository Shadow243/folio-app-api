<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\ConversationRepositoryInterface;
use App\Enums\ConversationType;
use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Events\Chat\ParticipantUpdated;
use App\Models\ContributionGroup;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use App\Support\Broadcaster;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ConversationRepository implements ConversationRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Conversation
    {
        return Conversation::create($data);
    }

    public function findOrFail(string $id): Conversation
    {
        return Conversation::with(['participants.user', 'contributionGroup', 'project', 'latestMessage.sender'])
            ->findOrFail($id);
    }

    /** @return LengthAwarePaginator<Conversation> */
    public function forUser(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $paginator = Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id)
                ->where('invitation_status', InvitationStatus::Active))
            ->with(['participants.user', 'contributionGroup', 'project', 'latestMessage.sender'])
            ->orderByDesc('last_message_at')
            ->paginate($perPage);

        $paginator->getCollection()->each(function (Conversation $conversation) use ($user): void {
            $participant = $conversation->participants->firstWhere('user_id', $user->id);

            $conversation->unread_count = Message::where('conversation_id', $conversation->id)
                ->where('sender_id', '!=', $user->id)
                ->when(
                    $participant?->last_read_at,
                    fn ($q) => $q->where('created_at', '>', $participant->last_read_at)
                )
                ->count();
        });

        return $paginator;
    }

    public function addParticipant(
        Conversation $conversation,
        User $user,
        ParticipantRole $role,
        InvitationStatus $status,
    ): ConversationParticipant {
        return ConversationParticipant::create([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'role' => $role,
            'invitation_status' => $status,
            'joined_at' => $status === InvitationStatus::Active ? now() : null,
        ]);
    }

    public function existingDirectBetween(User $a, User $b): ?Conversation
    {
        // Une conversation "direct" n'a par construction que ces deux participants.
        return Conversation::query()
            ->where('type', ConversationType::Direct)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $a->id))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $b->id))
            ->first();
    }

    /** @param array<string, mixed> $data */
    public function update(Conversation $conversation, array $data): Conversation
    {
        $conversation->update($data);

        return $conversation->fresh(['participants.user', 'contributionGroup', 'project']);
    }

    public function linkToGroup(Conversation $conversation, ContributionGroup $group): Conversation
    {
        $conversation->update(['contribution_group_id' => $group->id, 'project_id' => null]);

        return $conversation->fresh(['contributionGroup', 'project']);
    }

    public function linkToProject(Conversation $conversation, Project $project): Conversation
    {
        $conversation->update(['project_id' => $project->id, 'contribution_group_id' => null]);

        return $conversation->fresh(['contributionGroup', 'project']);
    }

    public function unlink(Conversation $conversation): Conversation
    {
        $conversation->update(['contribution_group_id' => null, 'project_id' => null]);

        return $conversation->fresh(['contributionGroup', 'project']);
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        $conversation->participants()
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);

        $participant = $conversation->participants()->where('user_id', $user->id)->first();

        if ($participant !== null) {
            Broadcaster::emit(new ParticipantUpdated($participant->fresh('user'), 'read'));
        }
    }

    public function delete(Conversation $conversation): void
    {
        $conversation->delete();
    }
}
