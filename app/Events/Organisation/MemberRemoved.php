<?php

declare(strict_types=1);

namespace App\Events\Organisation;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberRemoved
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Organisation $organisation,
        public readonly User $member,
    ) {}
}
