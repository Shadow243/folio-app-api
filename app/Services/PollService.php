<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\PollRepositoryInterface;
use App\Contracts\Services\PollServiceInterface;
use App\Enums\InvitationStatus;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Poll;
use App\Models\User;

class PollService implements PollServiceInterface
{
    public function __construct(
        private readonly PollRepositoryInterface $repository,
    ) {}

    /** @param list<string> $optionIds */
    public function vote(User $user, Poll $poll, array $optionIds): Poll
    {
        $poll->loadMissing('message.conversation');
        $this->assertActiveParticipant($poll->message->conversation, $user);

        return $this->repository->vote($poll, $user, $optionIds);
    }

    public function retractVote(User $user, Poll $poll): Poll
    {
        $poll->loadMissing('message.conversation');
        $this->assertActiveParticipant($poll->message->conversation, $user);

        return $this->repository->retractVote($poll, $user);
    }

    public function close(User $user, Poll $poll): Poll
    {
        abort_unless($poll->created_by === $user->id, 403, 'Seul le créateur du sondage peut le clôturer.');

        return $this->repository->close($poll);
    }

    /** @return array<string, int> */
    public function tally(Poll $poll): array
    {
        return $this->repository->tally($poll);
    }

    private function assertActiveParticipant(Conversation $conversation, User $user): void
    {
        $isParticipant = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where('invitation_status', InvitationStatus::Active)
            ->exists();

        abort_unless($isParticipant, 403, 'Vous ne faites pas partie de cette conversation.');
    }
}
