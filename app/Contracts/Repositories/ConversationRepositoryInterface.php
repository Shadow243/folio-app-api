<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Enums\InvitationStatus;
use App\Enums\ParticipantRole;
use App\Models\ContributionGroup;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ConversationRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Conversation;

    public function findOrFail(string $id): Conversation;

    /** @return LengthAwarePaginator<Conversation> */
    public function forUser(User $user, int $perPage = 20): LengthAwarePaginator;

    public function existingDirectBetween(User $a, User $b): ?Conversation;

    /** Ajoute un participant déjà actif (créateur, ou pair d'une discussion directe) sans passer par le flux d'invitation. */
    public function addParticipant(
        Conversation $conversation,
        User $user,
        ParticipantRole $role,
        InvitationStatus $status,
    ): ConversationParticipant;

    /** @param array<string, mixed> $data */
    public function update(Conversation $conversation, array $data): Conversation;

    public function linkToGroup(Conversation $conversation, ContributionGroup $group): Conversation;

    public function linkToProject(Conversation $conversation, Project $project): Conversation;

    public function unlink(Conversation $conversation): Conversation;

    public function markRead(Conversation $conversation, User $user): void;

    public function delete(Conversation $conversation): void;
}
