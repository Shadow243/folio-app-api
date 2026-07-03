<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListConversationsAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    /** @return LengthAwarePaginator<Conversation> */
    public function execute(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $this->service->list($user, $perPage);
    }
}
