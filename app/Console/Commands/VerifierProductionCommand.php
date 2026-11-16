<?php

namespace App\Console\Commands;

use App\Services\Deploy\Controle;
use App\Services\Deploy\ProductionVerifier;
use Illuminate\Console\Command;

class VerifierProductionCommand extends Command
{
    protected $signature = 'adjia:verifier-production {--json : Rapport au format JSON} {--strict : Les avertissements deviennent bloquants}';

    protected $description = 'Contrôle l\'installation avant l\'ouverture du site (lecture seule) ; code de sortie non nul en cas de point bloquant';

    private const ETIQUETTES = [
        Controle::OK => ['OK', 'info'],
        Controle::INFO => ['INFO', 'comment'],
        Controle::AVERTISSEMENT => ['AVERTISSEMENT', 'comment'],
        Controle::BLOQUANT => ['BLOQUANT', 'error'],
    ];

    public function handle(ProductionVerifier $verificateur): int
    {
        $strict = (bool) $this->option('strict');
        $rapport = $verificateur->verifier();

        if ($this->option('json')) {
            $this->line(json_encode($rapport->toArray($strict), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            return $rapport->codeSortie($strict);
        }

        $groupe = null;
        foreach ($rapport->controles() as $controle) {
            if ($controle->groupe !== $groupe) {
                $groupe = $controle->groupe;
                $this->newLine();
                $this->line('<options=bold>' . $groupe . '</>');
            }
            [$texte, $style] = self::ETIQUETTES[$controle->niveau];
            $this->line(sprintf('  <%s>[%s]</%s> %s', $style, str_pad($texte, 13), $style, $controle->libelle));
            if ($controle->niveau !== Controle::OK && $controle->detail !== '') {
                $this->line('      ' . $controle->detail);
            }
        }

        $this->newLine();
        $this->line(sprintf(
            'Résumé : %d OK, %d information(s), %d avertissement(s), %d bloquant(s).',
            $rapport->nombre(Controle::OK), $rapport->nombre(Controle::INFO), $rapport->nombre(Controle::AVERTISSEMENT), $rapport->nombre(Controle::BLOQUANT)
        ));

        if ($rapport->codeSortie($strict) === 0) {
            $this->info('Le site peut être ouvert.' . ($rapport->nombre(Controle::AVERTISSEMENT) > 0 ? ' Traiter les avertissements dès que possible.' : ''));
        } else {
            $this->error($strict && $rapport->nombre(Controle::BLOQUANT) === 0
                ? 'Mode strict : les avertissements empêchent l\'ouverture.'
                : 'Ouverture déconseillée : corriger les points BLOQUANT.');
        }

        return $rapport->codeSortie($strict);
    }
}
