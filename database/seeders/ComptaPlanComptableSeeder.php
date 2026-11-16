<?php

namespace Database\Seeders;

use App\Services\Compta\ChartOfAccountsImporter;
use Illuminate\Database\Seeder;

/** Importe (ou met à jour) le plan comptable SYSCOHADA fourni par le client. Idempotent : clé = code du compte. */
class ComptaPlanComptableSeeder extends Seeder
{
    public function run()
    {
        $r = app(ChartOfAccountsImporter::class)->importer();
        if ($this->command) {
            $this->command->info($r['lus'] . ' comptes lus : ' . $r['crees'] . ' créés, ' . $r['mis_a_jour'] . ' mis à jour, ' . $r['conserves'] . ' sous-comptes personnalisés conservés.');
        }
    }
}
