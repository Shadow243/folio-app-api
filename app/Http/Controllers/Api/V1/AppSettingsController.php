<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppSettingsController extends Controller
{
    /** Récupérer tous les paramètres publics (catégories, devises…) */
    public function index(): JsonResponse
    {
        $settings = DB::table('app_settings')->get();

        $data = [];
        foreach ($settings as $setting) {
            $data[$setting->key] = json_decode($setting->value, true);
        }

        return response()->json($data);
    }

    /** Mettre à jour un paramètre (admin seulement) */
    public function update(Request $request, string $key): JsonResponse
    {
        $request->validate([
            'value' => ['required'],
        ]);

        DB::table('app_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => json_encode($request->input('value')), 'updated_at' => now()]
        );

        return response()->json(['message' => 'Paramètre mis à jour.']);
    }
}
