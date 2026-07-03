<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Message;
use App\Models\Poll;
use App\Models\User;

interface PollRepositoryInterface
{
    /** @param array<string, mixed> $pollData */
    public function createWithOptions(Message $message, User $creator, array $pollData): Poll;

    /** @param list<string> $optionIds */
    public function vote(Poll $poll, User $user, array $optionIds): Poll;

    public function retractVote(Poll $poll, User $user): Poll;

    public function close(Poll $poll): Poll;

    /** @return array<string, int> option_id => votes count */
    public function tally(Poll $poll): array;
}
