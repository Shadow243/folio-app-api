<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\ConversationParticipant;
use App\Models\User;

class DeclineInvitationAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    public function execute(User $user, ConversationParticipant $participant): ConversationParticipant
    {
        return $this->service->decline($user, $participant);
    }
}
