<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class MarkConversationReadAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    public function execute(User $user, Conversation $conversation): void
    {
        $this->service->markRead($user, $conversation);
    }
}
