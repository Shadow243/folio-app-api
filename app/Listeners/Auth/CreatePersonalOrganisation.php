<?php

declare(strict_types=1);

namespace App\Listeners\Auth;

use App\Enums\OrganisationRole;
use App\Enums\OrganisationType;
use App\Events\Auth\UserRegistered;
use App\Models\Organisation;

class CreatePersonalOrganisation
{
    public function handle(UserRegistered $event): void
    {
        $user = $event->user;

        $organisation = new Organisation([
            'name'      => $user->first_name . ' ' . $user->last_name,
            'type'      => OrganisationType::Family,
            'locale'    => $user->locale,
            'is_active' => true,
        ]);

        $organisation->created_by = $user->id;
        $organisation->save();

        $organisation->users()->attach($user->id, [
            'role'      => OrganisationRole::Admin->value,
            'joined_at' => now(),
        ]);
    }
}
