<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\Conversation;
use App\Models\User;

class RemoveParticipantAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    public function execute(User $actor, Conversation $conversation, User $target): void
    {
        $this->service->remove($actor, $conversation, $target);
    }
}
