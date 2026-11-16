<?php

namespace App\Console\Commands;

use App\Services\Facturation\DocumentService;
use Illuminate\Console\Command;

class ExpirerDevisCommand extends Command
{
    protected $signature = 'facturation:expirer-devis';

    protected $description = 'Passe en « expiré » les devis envoyés dont la date de validité est dépassée';

    public function handle(DocumentService $documents): int
    {
        $this->info($documents->expirerDevis() . ' devis expiré(s).');

        return self::SUCCESS;
    }
}
