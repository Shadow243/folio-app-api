<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class ShowConversationAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    public function execute(User $user, string $conversationId): Conversation
    {
        return $this->service->show($user, $conversationId);
    }
}
