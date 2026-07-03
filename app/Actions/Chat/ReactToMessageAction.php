<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;

class ReactToMessageAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    public function execute(User $user, Message $message, string $emoji): MessageReaction
    {
        return $this->service->react($user, $message, $emoji);
    }
}
