<?php

declare(strict_types=1);

namespace App\Http\Requests\Loans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RepayLoanRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'amount'         => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', Rule::in(['account', 'cash'])],
            'account_id'     => ['nullable', 'uuid', 'exists:accounts,id', 'required_if:payment_method,account'],
            'description'    => ['nullable', 'string', 'max:500'],
            'repaid_at'      => ['nullable', 'date'],
        ];
    }
}
