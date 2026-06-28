<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email:rfc,dns', 'unique:users,email'],
            'phone'      => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password'   => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'locale'     => ['nullable', 'string', 'in:fr,en'],
        ];
    }
}
