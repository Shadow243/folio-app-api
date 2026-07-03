<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Collection;

class ListMyInvitationsAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    /** @return Collection<int, ConversationParticipant> */
    public function execute(User $user): Collection
    {
        return $this->service->myInvitations($user);
    }
}
