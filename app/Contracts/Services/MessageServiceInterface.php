<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Support\Collection;

interface MessageServiceInterface
{
    /** @return Collection<int, Message> */
    public function list(User $user, Conversation $conversation, ?string $beforeId = null, int $limit = 30): Collection;

    public function sendText(User $sender, Conversation $conversation, string $body, ?string $replyToMessageId = null): Message;

    /** @param array<string, mixed> $pollData */
    public function sendPoll(User $sender, Conversation $conversation, array $pollData, ?string $replyToMessageId = null): Message;

    /** @param array<string, mixed> $data */
    public function sendAttachment(User $sender, Conversation $conversation, array $data, ?string $replyToMessageId = null): Message;

    /** @param array<string, mixed> $data */
    public function sendShare(User $sender, Conversation $conversation, array $data, ?string $replyToMessageId = null): Message;

    public function edit(User $user, Message $message, string $body): Message;

    public function deleteForEveryone(User $user, Message $message): void;

    public function deleteForMe(User $user, Message $message): void;

    public function react(User $user, Message $message, string $emoji): MessageReaction;

    public function unreact(User $user, Message $message): void;
}
