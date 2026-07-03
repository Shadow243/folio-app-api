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
use App\Models\ContributionGroup;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    /** @param array<string, mixed> $data */
    public function sendAttachment(User $sender, Conversation $conversation, array $data): Message
    {
        $this->assertActiveParticipant($conversation, $sender);

        $base64 = (string) $data['data'];
        $filename = (string) ($data['filename'] ?? 'fichier');
        $kind = (string) ($data['kind'] ?? 'document');

        $mime = null;
        if (preg_match('/^data:([^;]+);base64,/', $base64, $match)) {
            $mime = $match[1];
            $base64 = substr($base64, strpos($base64, ',') + 1);
        }

        $decoded = base64_decode($base64, strict: true);
        abort_if($decoded === false, 422, 'Fichier invalide.');

        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: Str::afterLast((string) $mime, '/') ?: 'bin';
        $path = "chat-attachments/{$conversation->id}/".Str::uuid()->toString().'.'.$extension;
        Storage::disk('public')->put($path, $decoded);

        $message = $this->repository->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'type' => MessageType::Attachment,
            'metadata' => [
                'kind' => $kind,
                'path' => $path,
                'filename' => $filename,
                'mime' => $mime,
                'size' => strlen($decoded),
            ],
        ]);

        $this->repository->announce($message);

        return $message->fresh(['sender', 'reactions']);
    }

    /** @param array<string, mixed> $data */
    public function sendShare(User $sender, Conversation $conversation, array $data): Message
    {
        $this->assertActiveParticipant($conversation, $sender);

        $snapshot = match ($data['shareable_type']) {
            'contribution_group' => $this->buildContributionGroupSnapshot((string) $data['shareable_id'], $sender),
            'project' => $this->buildProjectSnapshot((string) $data['shareable_id'], $sender),
            default => abort(422, 'Type de partage non supporté.'),
        };

        $message = $this->repository->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'type' => MessageType::Share,
            'metadata' => $snapshot,
        ]);

        $this->repository->announce($message);

        return $message->fresh(['sender', 'reactions']);
    }

    /** @return array<string, mixed> */
    private function buildContributionGroupSnapshot(string $id, User $sender): array
    {
        $group = ContributionGroup::with('organisation')->findOrFail($id);

        abort_unless(
            $group->organisation->users()->where('users.id', $sender->id)->exists(),
            403,
            'Accès non autorisé à cette cotisation.',
        );

        return [
            'shareable_type' => 'contribution_group',
            'shareable_id' => $group->id,
            'organisation_id' => $group->organisation_id,
            'name' => $group->name,
            'type_label' => $group->type->label(),
            'amount' => $group->amount,
            'currency' => $group->currency,
            'period_label' => $group->period->label(),
        ];
    }

    /** @return array<string, mixed> */
    private function buildProjectSnapshot(string $id, User $sender): array
    {
        $project = Project::with('organisation')->findOrFail($id);

        abort_unless(
            $project->organisation->users()->where('users.id', $sender->id)->exists(),
            403,
            'Accès non autorisé à ce projet.',
        );

        return [
            'shareable_type' => 'project',
            'shareable_id' => $project->id,
            'organisation_id' => $project->organisation_id,
            'name' => $project->name,
            'target_amount' => $project->target_amount,
            'currency' => $project->currency,
        ];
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
