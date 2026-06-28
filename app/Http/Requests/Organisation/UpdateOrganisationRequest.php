<?php

declare(strict_types=1);

namespace App\Http\Requests\Organisation;

use App\Enums\OrganisationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'string', 'max:150'],
            'type'        => ['sometimes', Rule::enum(OrganisationType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'locale'      => ['nullable', 'string', 'in:fr,en'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }
}
