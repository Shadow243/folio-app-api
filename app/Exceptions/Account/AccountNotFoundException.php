<?php

declare(strict_types=1);

namespace App\Exceptions\Account;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AccountNotFoundException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('account.not_found'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 404);
    }
}
