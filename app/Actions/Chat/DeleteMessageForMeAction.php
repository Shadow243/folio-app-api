<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Models\Message;
use App\Models\User;

class DeleteMessageForMeAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    public function execute(User $user, Message $message): void
    {
        $this->service->deleteForMe($user, $message);
    }
}
