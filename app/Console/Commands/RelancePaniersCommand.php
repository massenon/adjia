<?php

namespace App\Console\Commands;

use App\Services\Emails\AbandonedCartReminder;
use Illuminate\Console\Command;

class RelancePaniersCommand extends Command
{
    protected $signature = 'adjia:relance-paniers';

    protected $description = 'Envoie les relances de paniers abandonnés (1 h, 24 h, 72 h) et crée les relances CRM WhatsApp';

    public function handle(AbandonedCartReminder $reminder): int
    {
        $stats = $reminder->run(now());

        $this->info(sprintf(
            'Relances : %d e-mail(s) envoyé(s), %d relance(s) CRM, %d panier(s) récupéré(s), %d clos.',
            $stats['sent'], $stats['crm'], $stats['recovered'], $stats['expired']
        ));

        return self::SUCCESS;
    }
}
