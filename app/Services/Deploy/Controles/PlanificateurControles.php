<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Heartbeat;

/** Tâches planifiées (cron) et file d'attente. */
class PlanificateurControles extends Verification
{
    protected function groupe(): string
    {
        return 'Planificateur et file d\'attente';
    }

    public function controles(): array
    {
        $age = (new Heartbeat())->age();
        if ($age === null) {
            $battement = $this->avertir('Tâche planifiée vivante (cron)', 'Aucun battement : ajouter la ligne cron « * * * * * php artisan schedule:run » (relances, alertes et comptabilité en dépendent).');
        } elseif ($age > Heartbeat::TOLERANCE) {
            $battement = $this->avertir('Tâche planifiée vivante (cron)', 'Dernier battement il y a ' . intdiv($age, 60) . ' minutes : le cron semble arrêté.');
        } else {
            $battement = $this->ok('Tâche planifiée vivante (cron)', 'Dernier battement il y a ' . $age . ' s.');
        }

        $connexion = (string) config('queue.default');
        $file = $connexion === 'sync'
            ? $this->info('File d\'attente', 'QUEUE_CONNECTION=sync : les e-mails partent immédiatement, aucun worker à superviser.')
            : $this->info('File d\'attente', 'QUEUE_CONNECTION=' . $connexion . ' : un worker (php artisan queue:work, sous Supervisor) doit tourner en permanence.');

        return [$battement, $file];
    }
}
