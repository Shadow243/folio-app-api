<?php

declare(strict_types=1);

namespace App\Events\Organisation;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrganisationCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Organisation $organisation,
        public readonly User $creator,
    ) {}
}
