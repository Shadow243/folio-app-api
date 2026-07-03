<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\ConversationServiceInterface;
use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\User;

class CreateConversationAction
{
    public function __construct(private readonly ConversationServiceInterface $service) {}

    /** @param array<string, mixed> $data */
    public function execute(User $creator, array $data): Conversation
    {
        if ($data['type'] === ConversationType::Direct->value) {
            $other = User::findOrFail($data['participant_ids'][0]);

            return $this->service->createDirect($creator, $other);
        }

        return $this->service->createGroup($creator, $data, $data['participant_ids'] ?? []);
    }
}
