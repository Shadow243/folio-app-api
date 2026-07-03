<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'uuid', 'exists:accounts,id'],
            'to_account_id' => ['nullable', 'uuid', 'exists:accounts,id', 'different:account_id'],
            'project_id' => ['nullable', 'uuid', 'exists:projects,id'],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'max:10'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'transacted_at' => ['nullable', 'date'],
        ];
    }
}
