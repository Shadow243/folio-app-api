<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class UpdateConversationAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    /** @param array<string, mixed> $data */
    public function execute(User $user, Conversation $conversation, array $data): Conversation
    {
        if (! empty($data['contribution_group_id'])) {
            return $this->service->linkToGroup($user, $conversation, $data['contribution_group_id']);
        }

        if (! empty($data['project_id'])) {
            return $this->service->linkToProject($user, $conversation, $data['project_id']);
        }

        if (! empty($data['unlink'])) {
            return $this->service->unlink($user, $conversation);
        }

        return $this->service->update($user, $conversation, $data);
    }
}
