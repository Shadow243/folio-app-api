<?php

declare(strict_types=1);

namespace App\Http\Resources\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $spent = (int) ($this->spent ?? 0);
        $pct = $this->progressPercent($spent);
        $remaining = max(0, $this->target_amount - $spent);

        return [
            'id' => $this->id,
            'organisation_id' => $this->organisation_id,
            'name' => $this->name,
            'description' => $this->description,
            'target_amount' => $this->target_amount,
            'currency' => $this->currency,
            'color' => $this->color,
            'icon' => $this->icon ?? 'folder-outline',
            'target_date' => $this->target_date?->toDateString(),
            'is_active' => $this->is_active,
            'is_completed' => $this->is_completed,
            'completed_at' => $this->completed_at?->toISOString(),
            // Calculé
            'spent' => $spent,
            'remaining' => $remaining,
            'progress_percent' => $pct,
            'transactions_count' => $this->transactions_count ?? 0,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
