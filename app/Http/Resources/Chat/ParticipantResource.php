<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParticipantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->id,
                'full_name' => $this->user?->full_name,
                'avatar' => $this->user?->avatar,
            ]),
            'conversation' => $this->whenLoaded('conversation', fn () => [
                'id' => $this->conversation?->id,
                'type' => $this->conversation?->type?->value,
                'title' => $this->conversation?->title,
                'avatar' => $this->conversation?->avatar,
                'contribution_group_name' => $this->conversation?->contributionGroup?->name,
                'project_name' => $this->conversation?->project?->name,
            ]),
            'invited_by' => $this->whenLoaded('invitedBy', fn () => $this->invitedBy ? [
                'id' => $this->invitedBy->id,
                'full_name' => $this->invitedBy->full_name,
            ] : null),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'invitation_status' => $this->invitation_status->value,
            'invitation_status_label' => $this->invitation_status->label(),
            'invited_at' => $this->invited_at?->toISOString(),
            'joined_at' => $this->joined_at?->toISOString(),
            'left_at' => $this->left_at?->toISOString(),
            'last_read_at' => $this->last_read_at?->toISOString(),
        ];
    }
}
