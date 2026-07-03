<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ConversationServiceInterface
{
    public function createDirect(User $creator, User $other): Conversation;

    /** @param array<string, mixed> $data @param list<string> $participantUserIds */
    public function createGroup(User $creator, array $data, array $participantUserIds): Conversation;

    /** @return LengthAwarePaginator<Conversation> */
    public function list(User $user, int $perPage = 20): LengthAwarePaginator;

    public function show(User $user, string $conversationId): Conversation;

    /** @param array<string, mixed> $data */
    public function update(User $user, Conversation $conversation, array $data): Conversation;

    public function linkToGroup(User $user, Conversation $conversation, string $contributionGroupId): Conversation;

    public function linkToProject(User $user, Conversation $conversation, string $projectId): Conversation;

    public function unlink(User $user, Conversation $conversation): Conversation;

    public function markRead(User $user, Conversation $conversation): void;

    public function delete(User $user, Conversation $conversation): void;
}
