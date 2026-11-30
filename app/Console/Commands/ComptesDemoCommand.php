<?php

namespace App\Console\Commands;

use App\Services\Deploy\ComptesDemo;
use Illuminate\Console\Command;

/** Liste (lecture seule) des comptes de démonstration, par identifiant interne : jamais d'e-mail ni de mot de passe. */
class ComptesDemoCommand extends Command
{
    protected $signature = 'adjia:comptes-demo';

    protected $description = 'Liste les comptes de démonstration hérités du thème (lecture seule, sans adresse ni mot de passe)';

    public function handle(ComptesDemo $comptes): int
    {
        $plan = $comptes->analyser();
        $lignes = [];
        foreach ($plan['supprimables'] as $c) {
            $lignes[] = [$c['source'], $c['id'], $c['admin'] ? 'oui' : 'non', 'supprimable', ''];
        }
        foreach ($plan['ignores'] as $c) {
            $lignes[] = [$c['source'], $c['id'], $c['admin'] ? 'oui' : 'non', 'ignoré', 'historique : ' . implode(', ', $c['motifs'])];
        }

        $this->line(count($lignes) . ' compte(s) de démonstration (table users ou admins du thème).');
        if ($lignes !== []) {
            $this->table(['Table', 'Identifiant', 'Administrateur', 'État', 'Motif'], $lignes);
        }
        $this->line('Administrateurs actifs restants après suppression : ' . $plan['administrateurs_restants']);
        foreach ($plan['liees'] as $table => $n) {
            if ($n > 0) {
                $this->line(sprintf('  données liées (%s) : %d', $table, $n));
            }
        }

        return self::SUCCESS;
    }
}
