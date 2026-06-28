<?php

declare(strict_types=1);

namespace App\Http\Resources\Loan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanRepaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'loan_id'        => $this->loan_id,
            'amount'         => $this->amount,
            'currency'       => $this->currency,
            'payment_method' => $this->payment_method,
            'account_id'     => $this->account_id,
            'account_name'   => $this->whenLoaded('account', fn () => $this->account?->name),
            'description'    => $this->description,
            'repaid_at'      => $this->repaid_at?->toISOString(),
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
