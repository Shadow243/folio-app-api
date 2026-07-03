<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update([
            'expo_push_token' => $request->string('token'),
        ]);

        return response()->json(['message' => 'Token enregistré.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->update(['expo_push_token' => null]);

        return response()->json(['message' => 'Token supprimé.']);
    }
}
