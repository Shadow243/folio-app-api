<?php

declare(strict_types=1);

namespace App\Http\Resources\Contribution;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'tontine_order' => $this->tontine_order,
            'has_received_tontine' => $this->has_received_tontine,
            'received_at' => $this->received_at?->toISOString(),
            'is_active' => $this->is_active,
            // Calculé par le service
            'paid_this_cycle' => $this->paid_this_cycle ?? false,
            'payment_id' => $this->payment_id ?? null,
        ];
    }
}
