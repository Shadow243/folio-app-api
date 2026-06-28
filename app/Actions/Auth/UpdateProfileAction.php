<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class UpdateProfileAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $user, array $data): User
    {
        $update = [];

        if (array_key_exists('first_name', $data) && filled($data['first_name'])) {
            $update['first_name'] = $data['first_name'];
        }

        if (array_key_exists('last_name', $data) && filled($data['last_name'])) {
            $update['last_name'] = $data['last_name'];
        }

        // phone peut être null pour effacer la valeur existante
        if (array_key_exists('phone', $data)) {
            $update['phone'] = filled($data['phone']) ? $data['phone'] : null;
        }

        if (array_key_exists('locale', $data) && filled($data['locale'])) {
            $update['locale'] = $data['locale'];
        }

        if (array_key_exists('avatar', $data)) {
            $update['avatar'] = $this->storeAvatar($user, $data['avatar']);
        }

        if (! empty($update)) {
            $user->update($update);
            $user->refresh();
        }

        return $user;
    }

    private function storeAvatar(User $user, ?string $base64): ?string
    {
        if (! $base64) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            return null;
        }

        $ext = 'jpg';
        if (preg_match('/^data:image\/(\w+);base64,/', $base64, $match)) {
            $ext    = strtolower($match[1]);
            $base64 = substr($base64, strpos($base64, ',') + 1);
        }

        $decoded = base64_decode($base64, strict: true);
        if ($decoded === false) {
            return $user->avatar;
        }

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = 'avatars/' . $user->id . '.' . $ext;
        Storage::disk('public')->put($path, $decoded);

        return $path;
    }
}
