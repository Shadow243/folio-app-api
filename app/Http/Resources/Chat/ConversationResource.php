<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'title' => $this->title,
            'avatar' => $this->avatar,
            'created_by' => $this->created_by,
            'contribution_group_id' => $this->contribution_group_id,
            'contribution_group' => $this->whenLoaded('contributionGroup', fn () => $this->contributionGroup ? [
                'id' => $this->contributionGroup->id,
                'name' => $this->contributionGroup->name,
            ] : null),
            'project_id' => $this->project_id,
            'project' => $this->whenLoaded('project', fn () => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ] : null),
            'participants' => $this->whenLoaded('participants', fn () => ParticipantResource::collection($this->participants)),
            'last_message' => $this->whenLoaded('latestMessage', fn () => $this->latestMessage
                ? new MessageResource($this->latestMessage)
                : null),
            // Calculé par le service
            'unread_count' => $this->unread_count ?? 0,
            'last_message_at' => $this->last_message_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
