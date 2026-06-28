<?php

declare(strict_types=1);

namespace App\Http\Resources\Transaction;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'organisation_id'  => $this->organisation_id,
            'account_id'       => $this->account_id,
            'to_account_id'    => $this->to_account_id,
            'account_name'     => $this->whenLoaded('account', fn () => $this->account?->name),
            'to_account_name'  => $this->whenLoaded('toAccount', fn () => $this->toAccount?->name),
            'type'             => $this->type->value,
            'type_label'       => $this->type->label(),
            'status'           => $this->status->value,
            'status_label'     => $this->status->label(),
            'status_color'     => $this->status->color(),
            'amount'           => $this->amount,
            'currency'         => $this->currency,
            'category'         => $this->category,
            'description'      => $this->description,
            'reference'        => $this->reference,
            'submitted_by'     => $this->whenLoaded('submittedBy', fn () => [
                'id'        => $this->submittedBy?->id,
                'full_name' => $this->submittedBy?->full_name,
            ]),
            'approved_by'      => $this->whenLoaded('approvedBy', fn () => $this->approvedBy ? [
                'id'        => $this->approvedBy->id,
                'full_name' => $this->approvedBy->full_name,
            ] : null),
            'rejection_reason' => $this->rejection_reason,
            'transacted_at'    => $this->transacted_at?->toISOString(),
            'created_at'       => $this->created_at?->toISOString(),
        ];
    }
}
