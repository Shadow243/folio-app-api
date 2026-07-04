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
        $replyTo = $data['reply_to_message_id'] ?? null;

        return match ($data['type'] ?? 'text') {
            MessageType::Poll->value => $this->service->sendPoll($sender, $conversation, $data['poll'], $replyTo),
            MessageType::Attachment->value => $this->service->sendAttachment($sender, $conversation, $data['attachment'], $replyTo),
            MessageType::Share->value => $this->service->sendShare($sender, $conversation, $data['share'], $replyTo),
            default => $this->service->sendText($sender, $conversation, $data['body'], $replyTo),
        };
    }
}
