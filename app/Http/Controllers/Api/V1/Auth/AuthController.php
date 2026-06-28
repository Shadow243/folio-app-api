<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ConfirmTwoFactorAction;
use App\Actions\Auth\DisableTwoFactorAction;
use App\Actions\Auth\EnableTwoFactorAction;
use App\Actions\Auth\ResendEmailOtpAction;
use App\Actions\Auth\UpdateProfileAction;
use App\Actions\Auth\VerifyEmailAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorConfirmRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\Auth\AuthTokenResource;
use App\Http\Resources\Auth\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;

#[Group('Authentication — Session', 'Profil, vérification email et gestion de la 2FA.')]
class AuthController extends Controller
{
    /**
     * Profil utilisateur connecté
     *
     * Retourne les informations de l'utilisateur authentifié.
     */
    #[Authenticated]
    #[Response(status: 200, description: 'Profil utilisateur', content: '{"id":"uuid","first_name":"Jean","last_name":"Dupont","full_name":"Jean Dupont","email":"jean.dupont@example.com","phone":null,"locale":"fr","avatar":null,"is_active":true,"email_verified_at":"2026-01-01T00:00:00.000000Z","two_factor_enabled":false,"last_login_at":"2026-01-01T12:00:00.000000Z","roles":["member"],"created_at":"2026-01-01T00:00:00.000000Z"}')]
    public function me(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()));
    }

    /**
     * Mettre à jour le profil
     *
     * Met à jour les informations personnelles de l'utilisateur connecté.
     */
    #[Authenticated]
    #[BodyParam('first_name', 'string', required: false, example: 'Jean')]
    #[BodyParam('last_name', 'string', required: false, example: 'Dupont')]
    #[BodyParam('phone', 'string', required: false, example: '+237690000000')]
    #[BodyParam('locale', 'string', required: false, example: 'fr', description: 'fr ou en')]
    #[BodyParam('avatar', 'string', required: false, description: 'Image en base64 (data:image/jpeg;base64,...)')]
    #[Response(status: 200, description: 'Profil mis à jour')]
    public function updateProfile(UpdateProfileRequest $request, UpdateProfileAction $action): JsonResponse
    {
        $user = $action->execute($request->user(), $request->validated());

        return response()->json(new UserResource($user));
    }

    /**
     * Vérifier l'email
     *
     * Valide le code OTP à 6 chiffres reçu par email lors de l'inscription.
     */
    #[Authenticated]
    #[BodyParam('code', 'string', required: true, example: '123456', description: 'Code OTP à 6 chiffres')]
    #[Response(status: 200, description: 'Email vérifié', content: '{"message":"Email vérifié avec succès."}')]
    #[Response(status: 422, description: 'Code invalide ou expiré', content: '{"message":"Le code OTP est invalide ou a expiré."}')]
    public function verifyEmail(VerifyEmailRequest $request, VerifyEmailAction $action): JsonResponse
    {
        $user = $request->user();
        $action->execute($user, $request->validated('code'));

        // Révocation du token de vérification et création d'un token complet
        $user->currentAccessToken()->delete();
        $fullToken = $user->createToken('api-token', ['*'])->plainTextToken;

        return response()->json(new AuthTokenResource($fullToken, $user->fresh()));
    }

    /**
     * Renvoyer l'OTP de vérification
     *
     * Génère et renvoie un nouveau code OTP par email.
     */
    #[Authenticated]
    #[Response(status: 200, description: 'Code renvoyé', content: '{"message":"Un nouveau code a été envoyé à votre adresse email."}')]
    public function resendEmailOtp(Request $request, ResendEmailOtpAction $action): JsonResponse
    {
        $action->execute($request->user());

        return response()->json(['message' => __('auth.otp_resent')]);
    }

    /**
     * Activer la 2FA
     *
     * Génère un secret TOTP et retourne le QR code à scanner (Google Authenticator, Authy…).
     * Appeler `/two-factor/confirm` pour valider la configuration.
     */
    #[Authenticated]
    #[Response(status: 200, description: '2FA initialisée', content: '{"message":"Scannez le QR code avec votre application d\'authentification.","secret":"BASE32SECRET","qr_code_url":"otpauth://totp/FolioApp:jean.dupont@example.com?secret=BASE32SECRET&issuer=FolioApp"}')]
    public function enableTwoFactor(Request $request, EnableTwoFactorAction $action): JsonResponse
    {
        $data = $action->execute($request->user());

        return response()->json([
            'message'     => __('auth.two_factor_setup'),
            'secret'      => $data['secret'],
            'qr_code_url' => $data['qr_code_url'],
        ]);
    }

    /**
     * Confirmer la 2FA
     *
     * Vérifie le premier code TOTP pour confirmer la configuration,
     * puis active définitivement la 2FA sur le compte.
     */
    #[Authenticated]
    #[BodyParam('code', 'string', required: true, example: '654321', description: 'Code TOTP à 6 chiffres')]
    #[Response(status: 200, description: '2FA activée', content: '{"message":"Authentification à deux facteurs activée avec succès."}')]
    #[Response(status: 422, description: 'Code invalide', content: '{"message":"Le code OTP est invalide ou a expiré."}')]
    public function confirmTwoFactor(TwoFactorConfirmRequest $request, ConfirmTwoFactorAction $action): JsonResponse
    {
        $action->execute($request->user(), $request->validated('code'));

        return response()->json(['message' => __('auth.two_factor_enabled')]);
    }

    /**
     * Désactiver la 2FA
     *
     * Désactive la 2FA après vérification d'un code TOTP valide.
     */
    #[Authenticated]
    #[BodyParam('code', 'string', required: true, example: '123456', description: 'Code TOTP actuel pour confirmation')]
    #[Response(status: 200, description: '2FA désactivée', content: '{"message":"Authentification à deux facteurs désactivée."}')]
    #[Response(status: 422, description: 'Code invalide', content: '{"message":"Le code OTP est invalide ou a expiré."}')]
    public function disableTwoFactor(TwoFactorConfirmRequest $request, DisableTwoFactorAction $action): JsonResponse
    {
        $action->execute($request->user(), $request->validated('code'));

        return response()->json(['message' => __('auth.two_factor_disabled')]);
    }
}
