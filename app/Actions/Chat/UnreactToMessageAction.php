<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Models\Message;
use App\Models\User;

class UnreactToMessageAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    public function execute(User $user, Message $message): void
    {
        $this->service->unreact($user, $message);
    }
}
