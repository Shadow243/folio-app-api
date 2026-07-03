<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Contributions;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contribution\ContributionGroupResource;
use App\Models\ContributionGroup;
use App\Models\ContributionMember;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\ContributionInvitedNotification;
use App\Services\ContributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContributionController extends Controller
{
    public function __construct(private readonly ContributionService $service) {}

    /** Lister les groupes d'une organisation */
    public function index(Organisation $organisation): AnonymousResourceCollection
    {
        return ContributionGroupResource::collection(
            $this->service->listForOrganisation($organisation)
        );
    }

    /** Créer un groupe */
    public function store(Request $request, Organisation $organisation): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:cotisation,tontine'],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'max:10'],
            'period' => ['required', 'in:monthly,weekly,annual,custom'],
            'description' => ['nullable', 'string', 'max:500'],
            'account_id' => ['nullable', 'uuid', 'exists:accounts,id'],
        ]);

        $group = $this->service->createGroup($organisation, $request->user(), $data);

        return response()->json(new ContributionGroupResource($group->load('members')), 201);
    }

    /** Détail d'un groupe (avec membres et statut du cycle) */
    public function show(Organisation $organisation, ContributionGroup $contribution): JsonResponse
    {
        $groups = $this->service->listForOrganisation($organisation);
        $group = $groups->firstWhere('id', $contribution->id) ?? $contribution->load('members');

        return response()->json(new ContributionGroupResource($group));
    }

    /** Ajouter un membre (externe ou utilisateur de l'app via email) */
    public function addMember(Request $request, Organisation $organisation, ContributionGroup $contribution): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],   // pour inviter un utilisateur enregistré
            'tontine_order' => ['nullable', 'integer', 'min:1'],
        ]);

        // Si email fourni, chercher l'utilisateur correspondant
        if (! empty($data['email'])) {
            $user = User::where('email', $data['email'])->first();
            if ($user) {
                $data['user_id'] = $user->id;
                $data['name'] = $data['name'] ?: $user->full_name;
                $data['invitation_status'] = 'invited';
                $data['invited_at'] = now();
                // Notifier l'utilisateur
                $user->notify(new ContributionInvitedNotification($contribution));
            }
        }

        $member = $this->service->addMember($contribution, $data);

        return response()->json($member->load('user'), 201);
    }

    /** Mes groupes de cotisation (pour un utilisateur connecté) */
    public function myGroups(Request $request): JsonResponse
    {
        $memberships = ContributionMember::where('user_id', $request->user()->id)
            ->with(['group.organisation', 'group.members'])
            ->get();

        return response()->json($memberships);
    }

    /** Accepter une invitation */
    public function acceptInvitation(Request $request, ContributionMember $member): JsonResponse
    {
        abort_if($member->user_id !== $request->user()->id, 403);

        $member->update([
            'invitation_status' => 'active',
            'joined_at' => now(),
        ]);

        return response()->json(['message' => 'Invitation acceptée.']);
    }

    /** Quitter un groupe */
    public function leave(Request $request, Organisation $organisation, ContributionGroup $contribution): JsonResponse
    {
        $member = ContributionMember::where('group_id', $contribution->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $member->update(['is_active' => false, 'invitation_status' => 'left']);

        return response()->json(['message' => 'Vous avez quitté le groupe.']);
    }

    /** Enregistrer un paiement */
    public function recordPayment(Request $request, Organisation $organisation, ContributionGroup $contribution): JsonResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'uuid', 'exists:contribution_members,id'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'cycle_label' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'in:cash,account'],
            'account_id' => ['nullable', 'uuid', 'exists:accounts,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $member = ContributionMember::findOrFail($data['member_id']);
        $payment = $this->service->recordPayment($continuation = $contribution, $member, $request->user(), $data);

        return response()->json($payment, 201);
    }

    /** Marquer un membre tontine comme ayant reçu le pot */
    public function markTontineReceived(Organisation $organisation, ContributionGroup $contribution, ContributionMember $member): JsonResponse
    {
        $member = $this->service->markTontineReceived($member);

        return response()->json($member);
    }

    /** Supprimer un groupe */
    public function destroy(Organisation $organisation, ContributionGroup $contribution): JsonResponse
    {
        $this->service->deleteGroup($contribution);

        return response()->json(['message' => 'Groupe supprimé.']);
    }
}
