<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushService
{
    private const EXPO_API = 'https://exp.host/--/api/v2/push/send';

    /**
     * Envoyer une notification push à un utilisateur.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        if (! $user->expo_push_token) {
            return;
        }

        $this->sendBatch([
            [
                'to' => $user->expo_push_token,
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'sound' => 'default',
                'badge' => 1,
            ],
        ]);
    }

    /**
     * Envoyer à plusieurs utilisateurs.
     *
     * @param  Collection<int, User>  $users
     * @param  array<string, mixed>  $data
     */
    public function sendToUsers(Collection $users, string $title, string $body, array $data = []): void
    {
        $messages = $users
            ->filter(fn (User $u) => $u->expo_push_token !== null)
            ->map(fn (User $u) => [
                'to' => $u->expo_push_token,
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'sound' => 'default',
                'badge' => 1,
            ])
            ->values()
            ->all();

        if (empty($messages)) {
            return;
        }

        $this->sendBatch($messages);
    }

    /** @param list<array<string, mixed>> $messages */
    private function sendBatch(array $messages): void
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->timeout(10)->post(self::EXPO_API, $messages);

            if (! $response->successful()) {
                Log::warning('Expo Push API error', ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error('Expo Push exception', ['error' => $e->getMessage()]);
        }
    }
}
