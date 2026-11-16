<?php

namespace Database\Seeders;

use App\Models\Compta\Journal;
use App\Services\Compta\AccountMapping;
use Illuminate\Database\Seeder;

/**
 * Journaux par défaut (VE, AC, BQ, CA, MM, OD, AN) et correspondance des comptes par défaut. Idempotent : un journal ou une
 * correspondance déjà personnalisés ne sont jamais modifiés.
 */
class ComptaDefaultsSeeder extends Seeder
{
    public function run()
    {
        foreach (Journal::DEFAUTS as $code => [$libelle, $type]) {
            Journal::firstOrCreate(['code' => $code], ['libelle' => $libelle, 'type' => $type, 'actif' => true]);
        }
        app(AccountMapping::class)->installerDefauts();
    }
}
