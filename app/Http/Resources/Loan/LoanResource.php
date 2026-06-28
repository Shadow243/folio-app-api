<?php

declare(strict_types=1);

namespace App\Http\Resources\Loan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'organisation_id'  => $this->organisation_id,
            'direction'        => $this->direction->value,
            'direction_label'  => $this->direction->label(),
            'contact_name'     => $this->contact_name,
            'contact_phone'    => $this->contact_phone,
            'amount'           => $this->amount,
            'amount_remaining' => $this->amount_remaining,
            'currency'         => $this->currency,
            'account_id'       => $this->account_id,
            'account_name'     => $this->whenLoaded('account', fn () => $this->account?->name),
            'status'           => $this->status->value,
            'status_label'     => $this->status->label(),
            'status_color'     => $this->status->color(),
            'progress_percent' => $this->progressPercent(),
            'due_date'         => $this->due_date?->toDateString(),
            'loaned_at'        => $this->loaned_at?->toISOString(),
            'paid_at'          => $this->paid_at?->toISOString(),
            'description'      => $this->description,
            'repayments_count' => $this->whenCounted('repayments'),
            'repayments'       => LoanRepaymentResource::collection($this->whenLoaded('repayments')),
            'created_at'       => $this->created_at?->toISOString(),
        ];
    }
}
