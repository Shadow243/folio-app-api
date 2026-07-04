<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Contracts\Services\MessageServiceInterface;
use App\Models\Message;
use App\Models\User;

class EditMessageAction
{
    public function __construct(private readonly MessageServiceInterface $service) {}

    public function execute(User $user, Message $message, string $body): Message
    {
        return $this->service->edit($user, $message, $body);
    }
}
