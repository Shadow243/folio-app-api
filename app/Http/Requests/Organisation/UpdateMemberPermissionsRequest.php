<?php

declare(strict_types=1);

namespace App\Http\Requests\Organisation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'can_submit_transactions' => ['required', 'boolean'],
            'transaction_limit'       => ['required', 'integer', 'min:0'],
        ];
    }
}
