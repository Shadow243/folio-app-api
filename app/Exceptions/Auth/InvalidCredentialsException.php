<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class InvalidCredentialsException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('auth.failed'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 401);
    }
}
