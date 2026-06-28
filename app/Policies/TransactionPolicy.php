<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrganisationRole;
use App\Enums\TransactionStatus;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user, Organisation $organisation): bool
    {
        return $organisation->hasMember($user);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        $org = Organisation::find($transaction->organisation_id);
        return $org ? $org->hasMember($user) : false;
    }

    public function create(User $user, Organisation $organisation): bool
    {
        $membership = $organisation->getMembership($user);
        if (! $membership) {
            return false;
        }

        // Admin peut toujours créer
        if ($membership->role === OrganisationRole::Admin) {
            return true;
        }

        // Membre avec permission de soumettre
        return (bool) ($membership->can_submit_transactions ?? false);
    }

    /** Approuver = réservé aux admins */
    public function approve(User $user, Organisation|Transaction $resource): bool
    {
        $org = $resource instanceof Organisation
            ? $resource
            : Organisation::find($resource->organisation_id);

        return $org ? $org->isAdmin($user) : false;
    }
}
