<?php

namespace App\Console\Commands;

use App\Services\Stock\StockAlertService;
use Illuminate\Console\Command;

/** Envoie le récapitulatif des alertes de stock (au plus une fois par jour et par alerte). Planifiée chaque jour. */
class StockAlertesCommand extends Command
{
    protected $signature = 'stock:alertes';

    protected $description = 'Envoie le récapitulatif des alertes de stock et d’achats (idempotent : une fois par jour et par alerte).';

    public function handle(StockAlertService $alertes): int
    {
        $resultat = $alertes->envoyer();
        $this->info($resultat['dues'] . ' alerte(s) à notifier, ' . $resultat['envoyees'] . ' envoyée(s).' . ($resultat['raison'] ? ' ' . $resultat['raison'] : ''));

        return self::SUCCESS;
    }
}
