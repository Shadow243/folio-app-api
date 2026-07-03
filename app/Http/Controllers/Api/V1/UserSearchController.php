<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContributionMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSearchController extends Controller
{
    /**
     * Rechercher des utilisateurs par nom, email ou téléphone.
     * Retourne 10 résultats max, exclut l'utilisateur connecté.
     */
    public function search(Request $request): JsonResponse
    {
        $q = $request->string('q')->trim();

        if ($q->isEmpty() || $q->length() < 2) {
            return response()->json([]);
        }

        $users = User::where('id', '!=', $request->user()->id)
            ->where(function ($query) use ($q): void {
                $query->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$q}%"])
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            })
            ->select(['id', 'first_name', 'last_name', 'email', 'phone', 'avatar'])
            ->limit(10)
            ->get();

        return response()->json($users->map(fn (User $u) => [
            'id' => $u->id,
            'full_name' => $u->full_name,
            'email' => $u->email,
            'phone' => $u->phone,
            'avatar' => $u->avatar,
        ]));
    }

    /**
     * Mes invitations en attente dans des groupes de cotisation.
     */
    public function myInvitations(Request $request): JsonResponse
    {
        $invitations = ContributionMember::where('user_id', $request->user()->id)
            ->where('invitation_status', 'invited')
            ->with(['group' => fn ($q) => $q->with('organisation')])
            ->get()
            ->map(fn (ContributionMember $m) => [
                'id' => $m->id,
                'group_id' => $m->group_id,
                'group_name' => $m->group?->name,
                'group_type' => $m->group?->type?->label(),
                'org_name' => $m->group?->organisation?->name,
                'amount' => $m->group?->amount,
                'currency' => $m->group?->currency,
                'period' => $m->group?->period?->label(),
                'invited_at' => $m->invited_at?->toISOString(),
            ]);

        return response()->json($invitations);
    }
}
