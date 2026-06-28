<?php

declare(strict_types=1);

namespace App\Http\Requests\Loans;

use App\Enums\LoanDirection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateLoanRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'direction'     => ['required', Rule::enum(LoanDirection::class)],
            'contact_name'  => ['required', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'amount'        => ['required', 'integer', 'min:1'],
            'currency'      => ['required', 'string', 'max:10'],
            'account_id'    => ['nullable', 'uuid', 'exists:accounts,id'],
            'due_date'      => ['nullable', 'date'],
            'description'   => ['nullable', 'string', 'max:500'],
            'loaned_at'     => ['nullable', 'date'],
        ];
    }
}
