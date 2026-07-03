<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class LeaveConversationAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    public function execute(User $user, Conversation $conversation): void
    {
        $this->service->leave($user, $conversation);
    }
}
