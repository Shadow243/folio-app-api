<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class TwoFactorRequiredException extends RuntimeException implements ShouldntReport
{
    public function __construct(private readonly string $challengeToken)
    {
        parent::__construct(__('auth.two_factor_required'));
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message'          => $this->getMessage(),
            'two_factor'       => true,
            'challenge_token'  => $this->challengeToken,
        ], 200);
    }
}
