<?php

declare(strict_types=1);

namespace App\Exceptions\Organisation;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class CannotRemoveLastAdminException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('organisation.cannot_remove_last_admin'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
