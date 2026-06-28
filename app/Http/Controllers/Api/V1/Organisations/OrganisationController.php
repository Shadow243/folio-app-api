<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Organisations;

use App\Actions\Organisation\CreateOrganisationAction;
use App\Actions\Organisation\DeleteOrganisationAction;
use App\Actions\Organisation\ListUserOrganisationsAction;
use App\Actions\Organisation\UpdateOrganisationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organisation\CreateOrganisationRequest;
use App\Http\Requests\Organisation\UpdateOrganisationRequest;
use App\Http\Resources\Organisation\OrganisationResource;
use App\Models\Organisation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Organisations', 'Gestion des organisations (famille, entreprise, association).')]
#[Authenticated]
class OrganisationController extends Controller
{
    /**
     * Lister mes organisations
     *
     * Retourne toutes les organisations dont l'utilisateur est membre.
     */
    #[Response(status: 200, description: 'Liste des organisations')]
    public function index(Request $request, ListUserOrganisationsAction $action): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Organisation::class);

        $organisations = $action->execute($request->user());

        return OrganisationResource::collection($organisations);
    }

    /**
     * Créer une organisation
     */
    #[BodyParam('name', 'string', required: true, example: 'Famille Dupont')]
    #[BodyParam('type', 'string', required: true, example: 'family', description: 'family | business | association')]
    #[BodyParam('description', 'string', required: false, example: 'Notre organisation familiale')]
    #[BodyParam('locale', 'string', required: false, example: 'fr', description: 'fr ou en')]
    #[Response(status: 201, description: 'Organisation créée')]
    #[Response(status: 422, description: 'Validation échouée')]
    public function store(CreateOrganisationRequest $request, CreateOrganisationAction $action): JsonResponse
    {
        $this->authorize('create', Organisation::class);

        $organisation = $action->execute($request->user(), $request->validated());

        return response()->json(new OrganisationResource($organisation), 201);
    }

    /**
     * Détails d'une organisation
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[Response(status: 200, description: 'Détails de l\'organisation')]
    #[Response(status: 403, description: 'Pas membre de cette organisation')]
    #[Response(status: 404, description: 'Organisation introuvable')]
    public function show(Organisation $organisation): JsonResponse
    {
        $this->authorize('view', $organisation);

        return response()->json(new OrganisationResource($organisation->loadCount('users as members_count')));
    }

    /**
     * Modifier une organisation
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[BodyParam('name', 'string', required: false, example: 'Nouveau nom')]
    #[BodyParam('description', 'string', required: false, example: 'Nouvelle description')]
    #[Response(status: 200, description: 'Organisation mise à jour')]
    #[Response(status: 403, description: 'Réservé aux administrateurs')]
    public function update(
        UpdateOrganisationRequest $request,
        Organisation $organisation,
        UpdateOrganisationAction $action,
    ): JsonResponse {
        $this->authorize('update', $organisation);

        $organisation = $action->execute($organisation, $request->validated());

        return response()->json(new OrganisationResource($organisation));
    }

    /**
     * Supprimer une organisation
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[Response(status: 200, description: 'Organisation supprimée', content: '{"message":"Organisation supprimée."}')]
    #[Response(status: 403, description: 'Réservé aux administrateurs')]
    public function destroy(Organisation $organisation, DeleteOrganisationAction $action): JsonResponse
    {
        $this->authorize('delete', $organisation);

        $action->execute($organisation);

        return response()->json(['message' => __('organisation.deleted')]);
    }
}
