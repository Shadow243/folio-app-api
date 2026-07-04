<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\ConversationRepositoryInterface;
use App\Contracts\Repositories\ParticipantRepositoryInterface;
use App\Contracts\Services\ConversationServiceInterface;
use App\Enums\ConversationType;
use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Events\Chat\ConversationCreated;
use App\Models\ContributionGroup;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use App\Support\Broadcaster;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ConversationService implements ConversationServiceInterface
{
    public function __construct(
        private readonly ConversationRepositoryInterface $repository,
        private readonly ParticipantRepositoryInterface $participantRepository,
    ) {}

    public function createDirect(User $creator, User $other): Conversation
    {
        $existing = $this->repository->existingDirectBetween($creator, $other);

        if ($existing !== null) {
            return $existing;
        }

        $conversation = $this->repository->create([
            'type' => ConversationType::Direct,
            'created_by' => $creator->id,
        ]);

        $this->repository->addParticipant($conversation, $creator, ParticipantRole::Owner, InvitationStatus::Active);
        $this->repository->addParticipant($conversation, $other, ParticipantRole::Member, InvitationStatus::Active);

        $fresh = $conversation->fresh(['participants.user']);

        Broadcaster::emit(new ConversationCreated($fresh, [$other->id]));

        return $fresh;
    }

    /** @param array<string, mixed> $data @param list<string> $participantUserIds */
    public function createGroup(User $creator, array $data, array $participantUserIds): Conversation
    {
        $conversation = $this->repository->create([
            'type' => ConversationType::Group,
            'title' => $data['title'],
            'avatar' => $data['avatar'] ?? null,
            'created_by' => $creator->id,
            'contribution_group_id' => $data['contribution_group_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
        ]);

        $this->repository->addParticipant($conversation, $creator, ParticipantRole::Owner, InvitationStatus::Active);

        if ($participantUserIds !== []) {
            $this->participantRepository->addParticipants($conversation, $creator, $participantUserIds);
        }

        return $conversation->fresh(['participants.user', 'contributionGroup', 'project']);
    }

    /** @return LengthAwarePaginator<Conversation> */
    public function list(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $this->repository->forUser($user, $perPage);
    }

    public function show(User $user, string $conversationId): Conversation
    {
        $conversation = $this->repository->findOrFail($conversationId);
        $this->authorizeParticipant($conversation, $user);

        return $conversation;
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, Conversation $conversation, array $data): Conversation
    {
        $this->authorizeOwner($conversation, $user);

        return $this->repository->update($conversation, array_intersect_key($data, array_flip(['title', 'avatar'])));
    }

    public function linkToGroup(User $user, Conversation $conversation, string $contributionGroupId): Conversation
    {
        $this->authorizeOwner($conversation, $user);

        $group = ContributionGroup::findOrFail($contributionGroupId);

        return $this->repository->linkToGroup($conversation, $group);
    }

    public function linkToProject(User $user, Conversation $conversation, string $projectId): Conversation
    {
        $this->authorizeOwner($conversation, $user);

        $project = Project::findOrFail($projectId);

        return $this->repository->linkToProject($conversation, $project);
    }

    public function unlink(User $user, Conversation $conversation): Conversation
    {
        $this->authorizeOwner($conversation, $user);

        return $this->repository->unlink($conversation);
    }

    public function markRead(User $user, Conversation $conversation): void
    {
        $this->authorizeParticipant($conversation, $user);

        $this->repository->markRead($conversation, $user);
    }

    public function delete(User $user, Conversation $conversation): void
    {
        $this->authorizeOwner($conversation, $user);

        $this->repository->delete($conversation);
    }

    private function authorizeParticipant(Conversation $conversation, User $user): void
    {
        $conversation->loadMissing('participants');
        $participant = $conversation->participants->firstWhere('user_id', $user->id);

        abort_if(
            $participant === null || $participant->invitation_status !== InvitationStatus::Active,
            403,
            'Vous ne faites pas partie de cette conversation.',
        );
    }

    private function authorizeOwner(Conversation $conversation, User $user): void
    {
        $conversation->loadMissing('participants');
        $participant = $conversation->participants->firstWhere('user_id', $user->id);

        abort_if(
            $participant === null || $participant->role !== ParticipantRole::Owner,
            403,
            'Seul le créateur de la conversation peut effectuer cette action.',
        );
    }
}
