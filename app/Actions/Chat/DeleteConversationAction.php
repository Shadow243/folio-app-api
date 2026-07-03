<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class DeleteConversationAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    public function execute(User $user, Conversation $conversation): void
    {
        $this->service->delete($user, $conversation);
    }
}
