<?php

namespace App\Console\Commands;

use App\Services\Chat\ConversationPurger;
use Illuminate\Console\Command;

class ChatPurger extends Command
{
    protected $signature = 'chat:purger {--jours= : Durée de conservation en jours (par défaut : le paramètre de l\'assistant, 90)}';

    protected $description = 'Supprime les conversations de l\'assistant de chat inactives depuis plus de N jours';

    public function handle(ConversationPurger $purger): int
    {
        $r = $purger->purger($this->option('jours') !== null ? (int) $this->option('jours') : null);
        $this->info($r['supprimees'] . ' conversation(s) supprimée(s), ' . $r['abandonnees'] . ' marquée(s) abandonnée(s).');

        return self::SUCCESS;
    }
}
