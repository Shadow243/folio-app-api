<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Organisations;

use App\Actions\Organisation\InviteMemberAction;
use App\Actions\Organisation\LeaveOrganisationAction;
use App\Actions\Organisation\RemoveMemberAction;
use App\Actions\Organisation\UpdateMemberPermissionsAction;
use App\Actions\Organisation\UpdateMemberRoleAction;
use App\Enums\OrganisationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organisation\InviteMemberRequest;
use App\Http\Requests\Organisation\UpdateMemberPermissionsRequest;
use App\Http\Requests\Organisation\UpdateMemberRoleRequest;
use App\Http\Resources\Organisation\OrganisationMemberResource;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Organisations — Membres', 'Gestion des membres, rôles et permissions de saisie.')]
#[Authenticated]
class OrganisationMemberController extends Controller
{
    /**
     * Lister les membres
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[Response(status: 200, description: 'Liste des membres avec leurs rôles et permissions')]
    public function index(Organisation $organisation): JsonResponse
    {
        $this->authorize('view', $organisation);

        $members = $organisation->users()->orderByPivot('joined_at')->get();

        return response()->json(OrganisationMemberResource::collection($members));
    }

    /**
     * Inviter un membre
     *
     * Ajoute un utilisateur existant à l'organisation. L'utilisateur doit avoir un compte.
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[BodyParam('email', 'string', required: true, example: 'marie.dupont@example.com')]
    #[BodyParam('role', 'string', required: true, example: 'member', description: 'admin | member | viewer')]
    #[Response(status: 201, description: 'Membre ajouté')]
    #[Response(status: 409, description: 'Utilisateur déjà membre')]
    public function store(
        InviteMemberRequest $request,
        Organisation $organisation,
        InviteMemberAction $action,
    ): JsonResponse {
        $this->authorize('inviteMember', $organisation);

        $membership = $action->execute(
            $organisation,
            $request->validated('email'),
            OrganisationRole::from($request->validated('role')),
            $request->user(),
        );

        $user = User::where('email', $request->validated('email'))->first();

        return response()->json(new OrganisationMemberResource($user), 201);
    }

    /**
     * Changer le rôle d'un membre
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('user', 'string', description: 'UUID du membre', example: 'uuid')]
    #[BodyParam('role', 'string', required: true, example: 'viewer', description: 'admin | member | viewer')]
    #[Response(status: 200, description: 'Rôle mis à jour', content: '{"message":"Rôle mis à jour."}')]
    #[Response(status: 422, description: 'Impossible de retirer le dernier administrateur')]
    public function updateRole(
        UpdateMemberRoleRequest $request,
        Organisation $organisation,
        User $user,
        UpdateMemberRoleAction $action,
    ): JsonResponse {
        $this->authorize('manageMember', $organisation);

        $action->execute($organisation, $user, OrganisationRole::from($request->validated('role')));

        return response()->json(['message' => __('organisation.member_role_updated')]);
    }

    /**
     * Définir les permissions de saisie d'un membre
     *
     * Accorde ou révoque le droit de soumettre des transactions, avec un plafond optionnel.
     * Les transactions soumises par ce membre passeront en attente de validation par un admin.
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('user', 'string', description: 'UUID du membre', example: 'uuid')]
    #[BodyParam('can_submit_transactions', 'boolean', required: true, example: true)]
    #[BodyParam('transaction_limit', 'integer', required: true, example: 50000, description: 'Plafond en centimes (0 = illimité)')]
    #[Response(status: 200, description: 'Permissions mises à jour', content: '{"message":"Permissions mises à jour."}')]
    public function updatePermissions(
        UpdateMemberPermissionsRequest $request,
        Organisation $organisation,
        User $user,
        UpdateMemberPermissionsAction $action,
    ): JsonResponse {
        $this->authorize('manageMember', $organisation);

        $action->execute(
            $organisation,
            $user,
            (bool) $request->validated('can_submit_transactions'),
            (int) $request->validated('transaction_limit'),
        );

        return response()->json(['message' => __('organisation.permissions_updated')]);
    }

    /**
     * Retirer un membre
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('user', 'string', description: 'UUID du membre à retirer', example: 'uuid')]
    #[Response(status: 200, description: 'Membre retiré', content: '{"message":"Membre retiré."}')]
    #[Response(status: 422, description: 'Impossible de retirer le dernier administrateur')]
    public function destroy(
        Organisation $organisation,
        User $user,
        RemoveMemberAction $action,
    ): JsonResponse {
        $this->authorize('manageMember', $organisation);

        $action->execute($organisation, $user);

        return response()->json(['message' => __('organisation.member_removed')]);
    }

    /**
     * Quitter une organisation
     *
     * L'utilisateur connecté quitte l'organisation. Interdit si dernier admin.
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[Response(status: 200, description: 'Vous avez quitté l\'organisation', content: '{"message":"Vous avez quitté l\'organisation."}')]
    #[Response(status: 422, description: 'Impossible de quitter : vous êtes le dernier administrateur')]
    public function leave(
        Request $request,
        Organisation $organisation,
        LeaveOrganisationAction $action,
    ): JsonResponse {
        $this->authorize('leave', $organisation);

        $action->execute($organisation, $request->user());

        return response()->json(['message' => __('organisation.left')]);
    }
}
