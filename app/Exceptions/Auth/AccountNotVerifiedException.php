<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AccountNotVerifiedException extends RuntimeException implements ShouldntReport
{
    public function __construct(private readonly string $verificationToken = '')
    {
        parent::__construct(__('auth.email_not_verified'));
    }

    public function render(): JsonResponse
    {
        $data = [
            'message'            => $this->getMessage(),
            'email_not_verified' => true,
        ];

        if ($this->verificationToken !== '') {
            $data['verification_token'] = $this->verificationToken;
        }

        return response()->json($data, 403);
    }
}
