<?php

declare(strict_types=1);

namespace App\Http\Resources\Account;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'organisation_id' => $this->organisation_id,
            'name'            => $this->name,
            'type'            => $this->type->value,
            'type_label'      => $this->type->label(),
            'icon'            => $this->icon ?? $this->type->icon(),
            'color'           => $this->color,
            'currency'        => $this->currency,
            'balance'         => $this->balance,
            'balance_formatted' => $this->formatted_balance,
            'initial_balance' => $this->initial_balance,
            'description'     => $this->description,
            'is_active'           => $this->is_active,
            'income_this_month'   => $this->when(
                isset($this->income_this_month),
                fn () => (int) $this->income_this_month,
            ),
            'expenses_this_month' => $this->when(
                isset($this->expenses_this_month),
                fn () => (int) $this->expenses_this_month,
            ),
            'created_at'          => $this->created_at?->toISOString(),
        ];
    }
}
