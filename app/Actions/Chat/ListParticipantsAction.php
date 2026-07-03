<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ParticipantServiceInterface;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use Illuminate\Support\Collection;

class ListParticipantsAction
{
    public function __construct(private readonly ParticipantServiceInterface $service) {}

    /** @return Collection<int, ConversationParticipant> */
    public function execute(Conversation $conversation): Collection
    {
        return $this->service->list($conversation);
    }
}
