<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'transaction_categories',
                'value' => json_encode([
                    'Alimentation', 'Transport', 'Santé', 'Éducation',
                    'Logement', 'Loisirs', 'Services', 'Salaires',
                    'Investissement', 'Remboursement', 'Cotisation',
                    'Tontine', 'Épargne', 'Transfert', 'Autre',
                ]),
                'description' => 'Catégories de transactions disponibles',
            ],
            [
                'key' => 'currencies',
                'value' => json_encode([
                    ['code' => 'XOF', 'name' => 'Franc CFA (UEMOA)',  'symbol' => 'FCFA'],
                    ['code' => 'XAF', 'name' => 'Franc CFA (CEMAC)',  'symbol' => 'FCFA'],
                    ['code' => 'EUR', 'name' => 'Euro',               'symbol' => '€'],
                    ['code' => 'USD', 'name' => 'Dollar américain',   'symbol' => '$'],
                    ['code' => 'GBP', 'name' => 'Livre sterling',     'symbol' => '£'],
                    ['code' => 'NGN', 'name' => 'Naira nigérian',     'symbol' => '₦'],
                    ['code' => 'GHS', 'name' => 'Cedi ghanéen',      'symbol' => '₵'],
                    ['code' => 'MAD', 'name' => 'Dirham marocain',    'symbol' => 'MAD'],
                    ['code' => 'TND', 'name' => 'Dinar tunisien',     'symbol' => 'DT'],
                    ['code' => 'MGA', 'name' => 'Ariary malgache',   'symbol' => 'Ar'],
                    ['code' => 'CDF', 'name' => 'Franc congolais',   'symbol' => 'FC'],
                ]),
                'description' => 'Devises disponibles dans l\'application',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, ['updated_at' => now(), 'created_at' => now()])
            );
        }
    }
}
