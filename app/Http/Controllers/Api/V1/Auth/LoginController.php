<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ForgotPasswordAction;
use App\Actions\Auth\LoginAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\ResetPasswordAction;
use App\Actions\Auth\TwoFactorChallengeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Http\Resources\Auth\AuthTokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Unauthenticated;

#[Group('Authentication — Connexion', 'Connexion, déconnexion et réinitialisation du mot de passe.')]
class LoginController extends Controller
{
    /**
     * Connexion
     *
     * Authentifie un utilisateur et retourne un Bearer token. Si la 2FA est activée,
     * retourne un `challenge_token` temporaire à utiliser sur `/two-factor/challenge`.
     */
    #[Unauthenticated]
    #[BodyParam('email', 'string', required: true, example: 'jean.dupont@example.com')]
    #[BodyParam('password', 'string', required: true, example: 'Secret12!')]
    #[Response(status: 200, description: 'Connexion réussie', content: '{"access_token":"1|abc123...","token_type":"Bearer","user":{"id":"uuid","first_name":"Jean","last_name":"Dupont","email":"jean.dupont@example.com","roles":["member"]}}')]
    #[Response(status: 200, description: '2FA requise', content: '{"message":"Authentification à deux facteurs requise.","two_factor":true,"challenge_token":"2|xyz789..."}')]
    #[Response(status: 401, description: 'Identifiants invalides', content: '{"message":"Ces identifiants ne correspondent à aucun compte."}')]
    #[Response(status: 403, description: 'Email non vérifié ou compte désactivé', content: '{"message":"Veuillez vérifier votre adresse email avant de vous connecter."}')]
    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $result = $action->execute($request->email, $request->password);

        return response()->json(new AuthTokenResource($result['token'], $result['user']));
    }

    /**
     * Déconnexion
     *
     * Révoque le Bearer token actuel.
     */
    #[Authenticated]
    #[Response(status: 200, description: 'Déconnexion réussie', content: '{"message":"Déconnexion réussie."}')]
    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        $action->execute($request->user());

        return response()->json(['message' => __('auth.logged_out')]);
    }

    /**
     * Challenge 2FA
     *
     * Échange le `challenge_token` (reçu au login) + un code TOTP valide
     * contre un Bearer token complet.
     */
    #[Authenticated]
    #[BodyParam('code', 'string', required: true, example: '123456', description: 'Code TOTP à 6 chiffres')]
    #[Response(status: 200, description: 'Token émis', content: '{"access_token":"3|def456...","token_type":"Bearer","user":{"id":"uuid","email":"jean.dupont@example.com"}}')]
    #[Response(status: 422, description: 'Code invalide', content: '{"message":"Le code OTP est invalide ou a expiré."}')]
    public function twoFactorChallenge(TwoFactorChallengeRequest $request, TwoFactorChallengeAction $action): JsonResponse
    {
        $result = $action->execute($request->user(), $request->validated('code'));

        return response()->json(new AuthTokenResource($result['token'], $result['user']));
    }

    /**
     * Mot de passe oublié
     *
     * Envoie un code OTP de réinitialisation par email.
     * Réponse identique que l'email existe ou non (protection anti-énumération).
     */
    #[Unauthenticated]
    #[BodyParam('email', 'string', required: true, example: 'jean.dupont@example.com')]
    #[Response(status: 200, description: 'Code envoyé', content: '{"message":"Si cet email existe, un code de réinitialisation a été envoyé."}')]
    public function forgotPassword(ForgotPasswordRequest $request, ForgotPasswordAction $action): JsonResponse
    {
        $action->execute($request->validated('email'));

        return response()->json(['message' => __('auth.password_reset_sent')]);
    }

    /**
     * Réinitialiser le mot de passe
     *
     * Applique le nouveau mot de passe via le code OTP reçu par email.
     * Tous les tokens existants sont révoqués.
     */
    #[Unauthenticated]
    #[BodyParam('email', 'string', required: true, example: 'jean.dupont@example.com')]
    #[BodyParam('code', 'string', required: true, example: '654321', description: 'Code OTP reçu par email')]
    #[BodyParam('password', 'string', required: true, example: 'NewSecret12!')]
    #[BodyParam('password_confirmation', 'string', required: true, example: 'NewSecret12!')]
    #[Response(status: 200, description: 'Mot de passe réinitialisé', content: '{"message":"Mot de passe réinitialisé avec succès."}')]
    #[Response(status: 422, description: 'Code invalide ou expiré', content: '{"message":"Le code OTP est invalide ou a expiré."}')]
    public function resetPassword(ResetPasswordRequest $request, ResetPasswordAction $action): JsonResponse
    {
        $action->execute(
            $request->validated('email'),
            $request->validated('code'),
            $request->validated('password'),
        );

        return response()->json(['message' => __('auth.password_reset')]);
    }
}
