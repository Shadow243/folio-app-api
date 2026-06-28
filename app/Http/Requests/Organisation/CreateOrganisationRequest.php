<?php

declare(strict_types=1);

namespace App\Http\Requests\Organisation;

use App\Enums\OrganisationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateOrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:150'],
            'type'        => ['required', Rule::enum(OrganisationType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'locale'      => ['nullable', 'string', 'in:fr,en'],
        ];
    }
}
