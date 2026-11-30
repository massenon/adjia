<?php

namespace App\Console\Commands;

use App\Services\Deploy\ComptesDemo;
use Illuminate\Console\Command;

class SupprimerComptesDemoCommand extends Command
{
    protected $signature = 'adjia:supprimer-comptes-demo
        {--dry-run : Affiche ce qui serait supprimé, sans rien modifier}
        {--confirmer : Confirme la suppression (sinon une question est posée)}';

    protected $description = 'Supprime les comptes de démonstration du thème et leurs données liées (transaction ; jamais le dernier administrateur ni un compte ayant des commandes, devis, factures pro forma ou ventes)';

    public function handle(ComptesDemo $comptes): int
    {
        $this->call('adjia:comptes-demo');
        $plan = $comptes->analyser();

        if ($plan['supprimables'] === []) {
            $this->info('Rien à supprimer.');

            return self::SUCCESS;
        }
        if ($plan['administrateurs_restants'] < 1) {
            $this->error('Refusé : cela supprimerait le dernier administrateur actif. Créer d\'abord un autre administrateur : php artisan adjia:creer-admin.');

            return self::FAILURE;
        }
        if ($this->option('dry-run')) {
            $this->comment('Simulation : rien n\'a été modifié.');

            return self::SUCCESS;
        }
        if (! $this->option('confirmer') && ! ($this->input->isInteractive() && $this->confirm('Supprimer définitivement ces comptes et leurs données liées (sauvegarde faite) ?', false))) {
            $this->error('Suppression non confirmée : relancer avec --confirmer (après une sauvegarde de la base).');

            return self::FAILURE;
        }

        $resultat = $comptes->supprimer();
        $this->info(sprintf('Supprimé : %d utilisateur(s), %d compte(s) du thème, %d donnée(s) liée(s). Relancer : php artisan adjia:verifier-production', $resultat['utilisateurs'], $resultat['admins_theme'], $resultat['donnees_liees']));

        return self::SUCCESS;
    }
}
