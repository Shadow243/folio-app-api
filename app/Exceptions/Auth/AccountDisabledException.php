<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AccountDisabledException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('auth.account_disabled'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 403);
    }
}
