<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Poll;
use App\Models\User;

interface PollServiceInterface
{
    /** @param list<string> $optionIds */
    public function vote(User $user, Poll $poll, array $optionIds): Poll;

    public function retractVote(User $user, Poll $poll): Poll;

    public function close(User $user, Poll $poll): Poll;

    /** @return array<string, int> option_id => votes count */
    public function tally(Poll $poll): array;
}
