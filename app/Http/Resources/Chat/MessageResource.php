<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Enums\MessageType;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;
        $isDeleted = $this->trashed();

        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_id' => $this->sender_id,
            'sender' => $this->whenLoaded('sender', fn () => [
                'id' => $this->sender?->id,
                'full_name' => $this->sender?->full_name,
                'avatar' => $this->sender?->avatar,
            ]),
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'is_deleted' => $isDeleted,
            'body' => $isDeleted ? null : $this->body,
            'poll' => $isDeleted ? null : $this->whenLoaded('poll', fn () => $this->poll ? new PollResource($this->poll) : null),
            'attachment' => (! $isDeleted && $this->type === MessageType::Attachment) ? [
                'kind' => $this->metadata['kind'] ?? 'document',
                'url' => Storage::disk('public')->url($this->metadata['path']),
                'filename' => $this->metadata['filename'] ?? null,
                'mime' => $this->metadata['mime'] ?? null,
                'size' => $this->metadata['size'] ?? null,
            ] : null,
            'share' => (! $isDeleted && $this->type === MessageType::Share) ? [
                'shareable_type' => $this->metadata['shareable_type'] ?? null,
                'shareable_id' => $this->metadata['shareable_id'] ?? null,
                'organisation_id' => $this->metadata['organisation_id'] ?? null,
                'name' => $this->metadata['name'] ?? null,
                'type_label' => $this->metadata['type_label'] ?? null,
                'amount' => $this->metadata['amount'] ?? null,
                'currency' => $this->metadata['currency'] ?? null,
                'period_label' => $this->metadata['period_label'] ?? null,
                'target_amount' => $this->metadata['target_amount'] ?? null,
            ] : null,
            'metadata' => (! $isDeleted && $this->type === MessageType::System) ? $this->metadata : null,
            'reactions' => $isDeleted ? [] : $this->whenLoaded('reactions', fn () => $this->reactions
                ->groupBy('emoji')
                ->map(fn ($group, $emoji) => [
                    'emoji' => $emoji,
                    'count' => $group->count(),
                    'reacted_by_me' => $group->contains('user_id', $userId),
                ])
                ->values()),
            'reply_to' => $this->whenLoaded('replyTo', fn () => $this->replyTo ? [
                'id' => $this->replyTo->id,
                'sender_name' => $this->replyTo->sender?->full_name,
                'type' => $this->replyTo->type->value,
                'preview' => $this->buildReplyPreview($this->replyTo),
            ] : null),
            'edited_at' => $this->edited_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function buildReplyPreview(Message $message): string
    {
        if ($message->trashed()) {
            return 'Message supprimé';
        }

        return match ($message->type) {
            MessageType::Poll => '📊 '.($message->poll?->question ?? 'Sondage'),
            MessageType::Attachment => ($message->metadata['kind'] ?? null) === 'image'
                ? '📷 Photo'
                : '📎 '.($message->metadata['filename'] ?? 'Document'),
            MessageType::Share => '🔗 '.($message->metadata['name'] ?? 'Partage'),
            MessageType::System => (string) Str::limit((string) $message->body, 80),
            MessageType::Text => (string) Str::limit((string) $message->body, 80),
        };
    }
}
