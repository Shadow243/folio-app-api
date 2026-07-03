<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Repositories\MessageRepositoryInterface;
use App\Enums\MessageType;
use App\Events\Chat\MessageReactionUpdated;
use App\Events\Chat\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use App\Services\ExpoPushService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MessageRepository implements MessageRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Message
    {
        return Message::create($data);
    }

    /** @return Collection<int, Message> */
    public function forConversation(Conversation $conversation, ?string $beforeId = null, int $limit = 30): Collection
    {
        $query = Message::where('conversation_id', $conversation->id)
            ->with(['sender', 'reactions', 'poll.options.votes'])
            ->orderByDesc('created_at');

        if ($beforeId !== null) {
            $cursor = Message::find($beforeId);

            if ($cursor !== null) {
                // Formater explicitement en chaîne avec microsecondes : le binding automatique
                // de Laravel pour un DateTimeInterface tronque à la seconde (grammaire par
                // défaut), ce qui casserait le curseur quand plusieurs messages partagent la même seconde.
                $query->where('created_at', '<', $cursor->created_at->format('Y-m-d H:i:s.u'));
            }
        }

        return $query->limit($limit)->get()->reverse()->values();
    }

    public function findOrFail(string $id): Message
    {
        return Message::with(['sender', 'reactions', 'poll.options.votes'])->findOrFail($id);
    }

    public function announce(Message $message): void
    {
        $message->loadMissing(['conversation', 'sender', 'poll']);
        $conversation = $message->conversation;
        $conversation->update(['last_message_at' => now()]);

        event(new MessageSent($message));

        $push = app(ExpoPushService::class);

        $recipients = $conversation->activeParticipants()
            ->where('user_id', '!=', $message->sender_id)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter();

        if ($recipients->isEmpty()) {
            return;
        }

        $senderName = $message->sender?->full_name ?? 'Quelqu\'un';
        $body = $message->type === MessageType::Poll
            ? '📊 Sondage : '.$message->poll?->question
            : (string) Str::limit((string) $message->body, 120);

        /** @var Collection<int, User> $recipients */
        $push->sendToUsers(
            $recipients,
            $conversation->title ?? $senderName,
            "{$senderName}: {$body}",
            ['type' => 'chat_message', 'conversation_id' => $conversation->id]
        );
    }

    public function softDelete(Message $message): void
    {
        $message->delete();
    }

    public function react(Message $message, User $user, string $emoji): MessageReaction
    {
        $reaction = MessageReaction::updateOrCreate(
            ['message_id' => $message->id, 'user_id' => $user->id],
            ['emoji' => $emoji],
        );

        event(new MessageReactionUpdated($message->fresh(['reactions'])));

        return $reaction;
    }

    public function unreact(Message $message, User $user): void
    {
        MessageReaction::where('message_id', $message->id)->where('user_id', $user->id)->delete();

        event(new MessageReactionUpdated($message->fresh(['reactions'])));
    }
}
