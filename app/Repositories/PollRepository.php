<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\PollRepositoryInterface;
use App\Events\Chat\PollVoteCast;
use App\Exceptions\Chat\PollClosedException;
use App\Models\Message;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use App\Support\Broadcaster;
use Illuminate\Support\Facades\DB;

class PollRepository implements PollRepositoryInterface
{
    /** @param array<string, mixed> $pollData */
    public function createWithOptions(Message $message, User $creator, array $pollData): Poll
    {
        return DB::transaction(function () use ($message, $creator, $pollData): Poll {
            $poll = Poll::create([
                'message_id' => $message->id,
                'question' => $pollData['question'],
                'allow_multiple' => $pollData['allow_multiple'] ?? false,
                'created_by' => $creator->id,
            ]);

            foreach (array_values($pollData['options']) as $position => $label) {
                PollOption::create([
                    'poll_id' => $poll->id,
                    'label' => $label,
                    'position' => $position,
                ]);
            }

            return $poll->fresh('options');
        });
    }

    /** @param list<string> $optionIds */
    public function vote(Poll $poll, User $user, array $optionIds): Poll
    {
        if ($poll->is_closed) {
            throw new PollClosedException;
        }

        DB::transaction(function () use ($poll, $user, $optionIds): void {
            PollVote::where('poll_id', $poll->id)->where('user_id', $user->id)->delete();

            $ids = $poll->allow_multiple ? $optionIds : array_slice($optionIds, 0, 1);

            foreach ($ids as $optionId) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $optionId,
                    'user_id' => $user->id,
                ]);
            }
        });

        return $this->broadcastTally($poll);
    }

    public function retractVote(Poll $poll, User $user): Poll
    {
        PollVote::where('poll_id', $poll->id)->where('user_id', $user->id)->delete();

        return $this->broadcastTally($poll);
    }

    public function close(Poll $poll): Poll
    {
        $poll->update(['is_closed' => true]);

        return $this->broadcastTally($poll);
    }

    /** @return array<string, int> */
    public function tally(Poll $poll): array
    {
        return $poll->options()
            ->withCount('votes')
            ->get()
            ->pluck('votes_count', 'id')
            ->all();
    }

    private function broadcastTally(Poll $poll): Poll
    {
        $fresh = $poll->fresh(['options.votes', 'message']);

        Broadcaster::emit(new PollVoteCast($fresh, $fresh->message->conversation_id));

        return $fresh;
    }
}
