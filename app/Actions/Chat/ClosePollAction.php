<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\PollServiceInterface;
use App\Models\Poll;
use App\Models\User;

class ClosePollAction
{
    public function __construct(private readonly PollServiceInterface $service) {}

    public function execute(User $user, Poll $poll): Poll
    {
        return $this->service->close($user, $poll);
    }
}
