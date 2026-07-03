<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\MessageRepositoryInterface;
use App\Contracts\Repositories\PollRepositoryInterface;
use App\Contracts\Services\MessageServiceInterface;
use App\Enums\InvitationStatus;
use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MessageService implements MessageServiceInterface
{
    /** @var list<string> */
    private const ALLOWED_EMOJI = ['👍', '❤️', '😂', '😮', '😢', '🙏'];

    public function __construct(
        private readonly MessageRepositoryInterface $repository,
        private readonly PollRepositoryInterface $pollRepository,
    ) {}

    /** @return Collection<int, Message> */
    public function list(User $user, Conversation $conversation, ?string $beforeId = null, int $limit = 30): Collection
    {
        $this->assertActiveParticipant($conversation, $user);

        return $this->repository->forConversation($conversation, $beforeId, $limit);
    }

    public function sendText(User $sender, Conversation $conversation, string $body): Message
    {
        $this->assertActiveParticipant($conversation, $sender);

        $message = $this->repository->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'type' => MessageType::Text,
            'body' => $body,
        ]);

        $this->repository->announce($message);

        return $message->fresh(['sender', 'reactions']);
    }

    /** @param array<string, mixed> $pollData */
    public function sendPoll(User $sender, Conversation $conversation, array $pollData): Message
    {
        $this->assertActiveParticipant($conversation, $sender);

        $message = DB::transaction(function () use ($sender, $conversation, $pollData): Message {
            $message = $this->repository->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'type' => MessageType::Poll,
            ]);

            $poll = $this->pollRepository->createWithOptions($message, $sender, $pollData);
            $message->update(['poll_id' => $poll->id]);

            return $message;
        });

        $this->repository->announce($message);

        return $message->fresh(['sender', 'reactions', 'poll.options']);
    }

    public function delete(User $user, Message $message): void
    {
        abort_unless($message->sender_id === $user->id, 403, 'Vous ne pouvez supprimer que vos propres messages.');

        $this->repository->softDelete($message);
    }

    public function react(User $user, Message $message, string $emoji): MessageReaction
    {
        $message->loadMissing('conversation');
        $this->assertActiveParticipant($message->conversation, $user);

        abort_unless(in_array($emoji, self::ALLOWED_EMOJI, true), 422, 'Emoji non supporté.');

        return $this->repository->react($message, $user, $emoji);
    }

    public function unreact(User $user, Message $message): void
    {
        $message->loadMissing('conversation');
        $this->assertActiveParticipant($message->conversation, $user);

        $this->repository->unreact($message, $user);
    }

    private function assertActiveParticipant(Conversation $conversation, User $user): void
    {
        $isParticipant = ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where('invitation_status', InvitationStatus::Active)
            ->exists();

        abort_unless($isParticipant, 403, 'Vous ne faites pas partie de cette conversation.');
    }
}
