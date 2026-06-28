<?php

declare(strict_types=1);

namespace App\Events\Organisation;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberAdded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Organisation $organisation,
        public readonly User $member,
        public readonly OrganisationRole $role,
        public readonly User $invitedBy,
    ) {}
}
