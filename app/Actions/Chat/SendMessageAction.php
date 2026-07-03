<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class SendMessageAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    /** @param array<string, mixed> $data */
    public function execute(User $sender, Conversation $conversation, array $data): Message
    {
        if (($data['type'] ?? 'text') === MessageType::Poll->value) {
            return $this->service->sendPoll($sender, $conversation, $data['poll']);
        }

        return $this->service->sendText($sender, $conversation, $data['body']);
    }
}
