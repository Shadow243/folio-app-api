<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OcrController extends Controller
{
    /**
     * Analyser un reçu/facture via Claude Vision et extraire les données de transaction.
     */
    public function analyzeReceipt(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'string'], // base64 avec ou sans prefix data:image/...
        ]);

        $apiKey = config('services.anthropic.key');

        if (! $apiKey) {
            return response()->json(['error' => 'OCR non configuré. Ajoutez ANTHROPIC_API_KEY dans .env.'], 503);
        }

        $base64 = $request->string('image');

        // Extraire le type MIME et les données brutes
        $mediaType = 'image/jpeg';
        $imageData = (string) $base64;

        if (str_contains($imageData, ',')) {
            [$header, $imageData] = explode(',', $imageData, 2);
            if (preg_match('/data:([^;]+);base64/', $header, $m)) {
                $mediaType = $m[1];
            }
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
                'model' => 'claude-haiku-4-5-20251001',
                'max_tokens' => 512,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'image',
                                'source' => [
                                    'type' => 'base64',
                                    'media_type' => $mediaType,
                                    'data' => $imageData,
                                ],
                            ],
                            [
                                'type' => 'text',
                                'text' => <<<'PROMPT'
Analyse ce reçu ou cette facture. Extrais uniquement ces données et retourne un JSON valide (sans markdown) :
{
  "amount": <montant total en nombre décimal, ex: 1500.00>,
  "currency": <code devise ISO 3 lettres, ex: "XOF", "EUR", "USD">,
  "date": <date au format "YYYY-MM-DD" ou null si non trouvée>,
  "merchant": <nom du commerçant ou établissement ou null>,
  "description": <description courte des articles achetés ou null>,
  "category": <catégorie suggérée parmi: Alimentation, Transport, Santé, Éducation, Logement, Loisirs, Services, Autre>
}
Si tu ne peux pas lire l'image ou qu'il ne s'agit pas d'un reçu, retourne: {"error": "Image non reconnue"}
PROMPT
                            ],
                        ],
                    ],
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('OCR API error', ['status' => $response->status(), 'body' => $response->body()]);

                return response()->json(['error' => 'Erreur OCR. Réessayez.'], 502);
            }

            $content = $response->json('content.0.text', '');
            $content = trim($content);

            // Nettoyer le JSON si entouré de markdown
            if (str_starts_with($content, '```')) {
                $content = preg_replace('/```(?:json)?\n?/', '', $content);
                $content = str_replace('```', '', $content);
                $content = trim($content);
            }

            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE || isset($data['error'])) {
                return response()->json(['error' => $data['error'] ?? 'Impossible d\'extraire les données.'], 422);
            }

            return response()->json([
                'amount' => isset($data['amount']) ? (float) $data['amount'] : null,
                'currency' => $data['currency'] ?? 'XOF',
                'date' => $data['date'] ?? null,
                'merchant' => $data['merchant'] ?? null,
                'description' => $data['description'] ?? null,
                'category' => $data['category'] ?? null,
            ]);

        } catch (\Exception $e) {
            Log::error('OCR exception', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Erreur lors de l\'analyse. Réessayez.'], 500);
        }
    }
}
