<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\Auth\AuthTokenResource;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Unauthenticated;

#[Group('Authentication — Inscription', 'Création de compte utilisateur.')]
class RegisterController extends Controller
{
    /**
     * Inscription
     *
     * Crée un compte utilisateur, envoie un OTP de vérification par email
     * et retourne un Bearer token pour accéder aux endpoints protégés (ex: vérification email).
     */
    #[Unauthenticated]
    #[BodyParam('first_name', 'string', required: true, example: 'Jean')]
    #[BodyParam('last_name', 'string', required: true, example: 'Dupont')]
    #[BodyParam('email', 'string', required: true, example: 'jean.dupont@example.com')]
    #[BodyParam('phone', 'string', required: false, example: '+237690000000')]
    #[BodyParam('password', 'string', required: true, example: 'Secret12!')]
    #[BodyParam('password_confirmation', 'string', required: true, example: 'Secret12!')]
    #[BodyParam('locale', 'string', required: false, example: 'fr', description: 'fr ou en')]
    #[Response(status: 201, description: 'Compte créé', content: '{"access_token":"1|abc123...","token_type":"Bearer","user":{"id":"uuid","first_name":"Jean","last_name":"Dupont"}}')]
    #[Response(status: 422, description: 'Validation échouée', content: '{"message":"The email has already been taken.","errors":{"email":["The email has already been taken."]}}')]
    public function __invoke(RegisterRequest $request, RegisterUserAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        return response()->json(
            new AuthTokenResource($result['token'], $result['user']),
            201,
        );
    }
}
