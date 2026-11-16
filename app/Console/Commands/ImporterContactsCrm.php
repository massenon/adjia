<?php

namespace App\Console\Commands;

use App\Services\Crm\ContactImporter;
use Illuminate\Console\Command;

class ImporterContactsCrm extends Command
{
    protected $signature = 'crm:importer-contacts {--dry-run : Simule sans rien enregistrer} {--limit= : Nombre maximal de lignes lues par source}';

    protected $description = 'Importe les messages de contact, abonnés newsletter et comptes inscrits comme clients CRM (idempotent)';

    public function handle(ContactImporter $importer): int
    {
        $limite = $this->option('limit') !== null ? max(1, (int) $this->option('limit')) : null;
        $simulation = (bool) $this->option('dry-run');

        $c = $importer->importer($simulation, $limite);

        $this->info($simulation ? 'Simulation (rien n\'est enregistré)' : 'Import terminé');
        $this->table(['Compteur', 'Valeur'], [
            ['Lignes lues', $c['lus']],
            ['Clients créés', $c['crees']],
            ['Clients fusionnés (déjà existants)', $c['fusionnes']],
            ['Messages déjà importés', $c['deja_importes']],
            ['Ignorés (spam)', $c['ignores_spam']],
            ['Ignorés (sans coordonnées)', $c['ignores_sans_coordonnees']],
            ['Interactions créées', $c['interactions']],
            ['Opportunités créées', $c['opportunites']],
            ['Relances créées', $c['relances']],
        ]);

        return self::SUCCESS;
    }
}
