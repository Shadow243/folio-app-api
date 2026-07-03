<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Support\Collection;

interface MessageRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Message;

    /** @return Collection<int, Message> */
    public function forConversation(Conversation $conversation, ?string $beforeId = null, int $limit = 30): Collection;

    public function findOrFail(string $id): Message;

    /**
     * Marque la conversation comme mise à jour, diffuse l'événement temps réel et notifie
     * (push) les participants actifs autres que l'expéditeur. À appeler une fois le message
     * (et son éventuel sondage) entièrement assemblé.
     */
    public function announce(Message $message): void;

    public function softDelete(Message $message): void;

    public function react(Message $message, User $user, string $emoji): MessageReaction;

    public function unreact(Message $message, User $user): void;
}
