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
        // Relances de paniers abandonnés (séquence 1 h / 24 h / 72 h) et demandes d'avis après livraison.
        $schedule->command('adjia:relance-paniers')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('adjia:demandes-avis')->hourly()->withoutOverlapping();
        // Devis envoyés dont la validité est dépassée : passage en « expiré ».
        $schedule->command('facturation:expirer-devis')->dailyAt('01:00')->withoutOverlapping();
        // Alertes de stock bas, prix fournisseur expirés et bons de commande en retard (une fois par jour et par alerte).
        $schedule->command('stock:alertes')->dailyAt('07:30')->withoutOverlapping();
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
