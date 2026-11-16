<?php

namespace App\Console\Commands;

use App\Services\Emails\ReviewRequester;
use Illuminate\Console\Command;

class DemandesAvisCommand extends Command
{
    protected $signature = 'adjia:demandes-avis';

    protected $description = 'Envoie la demande d\'avis aux clients dont la commande est livrée depuis quelques jours';

    public function handle(ReviewRequester $requester): int
    {
        $this->info($requester->run(now()) . ' demande(s) d\'avis envoyée(s).');

        return self::SUCCESS;
    }
}
