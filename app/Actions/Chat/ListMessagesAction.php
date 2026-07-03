<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Collection;

class ListMessagesAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    /** @return Collection<int, Message> */
    public function execute(User $user, Conversation $conversation, ?string $beforeId = null, int $limit = 30): Collection
    {
        return $this->service->list($user, $conversation, $beforeId, $limit);
    }
}
