<?php

declare(strict_types=1);

namespace App\Http\Resources\Chat;

use App\Models\PollOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PollResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $userId = $request->user()?->id;

        return [
            'id' => $this->id,
            'message_id' => $this->message_id,
            'question' => $this->question,
            'allow_multiple' => $this->allow_multiple,
            'is_closed' => $this->is_closed,
            'closes_at' => $this->closes_at?->toISOString(),
            'created_by' => $this->created_by,
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn (PollOption $option) => [
                'id' => $option->id,
                'label' => $option->label,
                'position' => $option->position,
                'votes_count' => $option->relationLoaded('votes') ? $option->votes->count() : 0,
                'voted_by_me' => $option->relationLoaded('votes') && $option->votes->contains('user_id', $userId),
            ])),
            'total_votes' => $this->whenLoaded(
                'options',
                fn () => $this->options->sum(fn (PollOption $option) => $option->relationLoaded('votes') ? $option->votes->count() : 0)
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
