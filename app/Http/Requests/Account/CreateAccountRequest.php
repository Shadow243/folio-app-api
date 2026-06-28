<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:100'],
            'type'            => ['required', Rule::enum(AccountType::class)],
            'currency'        => ['nullable', 'string', 'size:3'],
            'initial_balance' => ['nullable', 'integer', 'min:0'],
            'icon'            => ['nullable', 'string', 'max:50'],
            'color'           => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'description'     => ['nullable', 'string', 'max:500'],
        ];
    }
}
