<?php

declare(strict_types=1);

namespace App\Http\Resources\Contribution;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $members = $this->whenLoaded('members');
        $membersCount = is_countable($members) ? count($members) : ($this->members_count ?? 0);
        $totalExpected = $this->amount * $membersCount;
        $totalCollectedCycle = (int) ($this->total_collected_cycle ?? 0);

        return [
            'id' => $this->id,
            'organisation_id' => $this->organisation_id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'amount' => $this->amount,
            'currency' => $this->currency,
            'period' => $this->period->value,
            'period_label' => $this->period->label(),
            'description' => $this->description,
            'is_active' => $this->is_active,
            'account_id' => $this->account_id,
            'members_count' => $membersCount,
            'current_cycle_label' => $this->currentCycleLabel(),
            'total_expected_cycle' => $totalExpected,
            'total_collected_cycle' => $totalCollectedCycle,
            'paid_count' => (int) ($this->paid_count ?? 0),
            'members' => ContributionMemberResource::collection($this->whenLoaded('members')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
