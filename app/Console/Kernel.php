<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Témoin de vie du planificateur : adjia:verifier-production avertit s'il date de plus de 5 minutes.
        $schedule->command('adjia:heartbeat')->everyMinute();
        // Relances de paniers abandonnés (séquence 1 h / 24 h / 72 h) et demandes d'avis après livraison.
        $schedule->command('adjia:relance-paniers')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('adjia:demandes-avis')->hourly()->withoutOverlapping();
        // Devis envoyés dont la validité est dépassée : passage en « expiré ».
        $schedule->command('facturation:expirer-devis')->dailyAt('01:00')->withoutOverlapping();
        // Alertes de stock bas, prix fournisseur expirés et bons de commande en retard (une fois par jour et par alerte).
        $schedule->command('stock:alertes')->dailyAt('07:30')->withoutOverlapping();
        // Comptabilité : rattrape les documents non encore comptabilisés et retente les écritures en brouillon (idempotent, sans doublon).
        $schedule->command('compta:generer')->dailyAt('02:30')->withoutOverlapping();
        // Assistant de chat : purge des conversations anciennes (durée de conservation réglable, 90 jours par défaut).
        $schedule->command('chat:purger')->dailyAt('03:15')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
