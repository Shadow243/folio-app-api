<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\PollServiceInterface;
use App\Models\Poll;
use App\Models\User;

class CastPollVoteAction
{
    public function __construct(private readonly PollServiceInterface $service) {}

    /** @param list<string> $optionIds */
    public function execute(User $user, Poll $poll, array $optionIds): Poll
    {
        return $this->service->vote($user, $poll, $optionIds);
    }
}
