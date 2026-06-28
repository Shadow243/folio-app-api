<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Accounts;

use App\Actions\Account\CreateAccountAction;
use App\Actions\Account\DeleteAccountAction;
use App\Actions\Account\ListOrganisationAccountsAction;
use App\Actions\Account\UpdateAccountAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\CreateAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Http\Resources\Account\AccountResource;
use App\Models\Account;
use App\Models\Organisation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Comptes', 'Gestion des comptes financiers d\'une organisation (banque, Mobile Money, caisse).')]
#[Authenticated]
class AccountController extends Controller
{
    /**
     * Lister les comptes d'une organisation
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[Response(status: 200, description: 'Liste des comptes')]
    public function index(
        Organisation $organisation,
        ListOrganisationAccountsAction $action,
    ): AnonymousResourceCollection {
        $this->authorize('viewAny', [Account::class, $organisation]);

        $accounts = $action->execute($organisation);

        return AccountResource::collection($accounts);
    }

    /**
     * Créer un compte
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[BodyParam('name', 'string', required: true, example: 'MTN MoMo')]
    #[BodyParam('type', 'string', required: true, example: 'mobile_money', description: 'bank | mobile_money | cash')]
    #[BodyParam('currency', 'string', required: false, example: 'XAF', description: 'Code ISO 4217')]
    #[BodyParam('initial_balance', 'integer', required: false, example: 150000, description: 'Solde initial en centimes')]
    #[BodyParam('icon', 'string', required: false, example: 'device-phone-mobile')]
    #[BodyParam('color', 'string', required: false, example: '#F59E0B', description: 'Couleur hex')]
    #[BodyParam('description', 'string', required: false, example: 'Mon compte Mobile Money principal')]
    #[Response(status: 201, description: 'Compte créé')]
    #[Response(status: 403, description: 'Réservé aux administrateurs')]
    public function store(
        CreateAccountRequest $request,
        Organisation $organisation,
        CreateAccountAction $action,
    ): JsonResponse {
        $this->authorize('create', [Account::class, $organisation]);

        $account = $action->execute($organisation, $request->user(), $request->validated());

        return response()->json(new AccountResource($account), 201);
    }

    /**
     * Détails d'un compte
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('account', 'string', description: 'UUID du compte', example: 'uuid')]
    #[Response(status: 200, description: 'Détails du compte')]
    #[Response(status: 404, description: 'Compte introuvable')]
    public function show(Organisation $organisation, Account $account): JsonResponse
    {
        $this->authorize('view', $account);

        return response()->json(new AccountResource($account));
    }

    /**
     * Modifier un compte
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('account', 'string', description: 'UUID du compte', example: 'uuid')]
    #[BodyParam('name', 'string', required: false, example: 'Nouveau nom')]
    #[BodyParam('color', 'string', required: false, example: '#2563EB')]
    #[Response(status: 200, description: 'Compte mis à jour')]
    #[Response(status: 403, description: 'Réservé aux administrateurs')]
    public function update(
        UpdateAccountRequest $request,
        Organisation $organisation,
        Account $account,
        UpdateAccountAction $action,
    ): JsonResponse {
        $this->authorize('update', $account);

        $account = $action->execute($account, $request->validated());

        return response()->json(new AccountResource($account));
    }

    /**
     * Supprimer un compte
     */
    #[UrlParam('organisation', 'string', description: 'UUID de l\'organisation', example: 'uuid')]
    #[UrlParam('account', 'string', description: 'UUID du compte', example: 'uuid')]
    #[Response(status: 200, description: 'Compte supprimé', content: '{"message":"Compte supprimé."}')]
    #[Response(status: 403, description: 'Réservé aux administrateurs')]
    public function destroy(
        Organisation $organisation,
        Account $account,
        DeleteAccountAction $action,
    ): JsonResponse {
        $this->authorize('delete', $account);

        $action->execute($account);

        return response()->json(['message' => __('account.deleted')]);
    }
}
