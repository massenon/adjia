<?php

namespace App\Console\Commands;

use Database\Seeders\ProductionRolloutSeeder;
use Illuminate\Console\Command;

class DeployerDonneesCommand extends Command
{
    protected $signature = 'adjia:deployer-donnees
        {--dry-run : Liste ce qui serait exécuté, sans rien écrire}
        {--sauvegarde-faite : Confirme qu\'une sauvegarde de la base (mysqldump) vient d\'être faite}
        {--forcer-contenu : Rejoue aussi le contenu (réglages, SEO, catalogue) déjà appliqué : écrase les retouches de l\'administration}';

    protected $description = 'Installe les données nécessaires à la production (permissions, plan comptable, catalogue...) dans le bon ordre, de façon idempotente';

    public function handle(): int
    {
        $rollout = $this->laravel->make(ProductionRolloutSeeder::class)->forcerContenu((bool) $this->option('forcer-contenu'));
        $plan = $rollout->plan();
        $applique = ProductionRolloutSeeder::contenuAppliqueLe();

        $this->line($this->option('dry-run') ? 'Simulation : rien ne sera écrit.' : 'Déploiement des données de production.');
        $this->line($applique !== null ? 'Contenu (réglages, SEO, catalogue) déjà appliqué le ' . $applique . ($this->option('forcer-contenu') ? ' : rejoué sur demande.' : ' : il sera ignoré.') : 'Contenu jamais appliqué : il le sera lors de cette exécution.');
        $this->newLine();

        foreach ($plan as $i => $etape) {
            $this->line(sprintf('%2d. [%s] %s %s', $i + 1, $etape['famille'], $etape['titre'], $etape['prevue'] ? '' : '(ignoré : déjà appliqué)'));
            $this->line('    ' . $etape['effet']);
        }

        $this->newLine();
        $this->line('Jamais exécutés en production :');
        foreach (ProductionRolloutSeeder::interdits() as $classe => $raison) {
            $this->line('  - ' . class_basename($classe) . ' : ' . $raison);
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (! $this->option('sauvegarde-faite') && ! $this->confirm('Avez-vous fait une sauvegarde complète de la base juste avant (mysqldump) ?', false)) {
            $this->error('Sauvegarde obligatoire : mysqldump -u UTILISATEUR -p NOM_BASE > sauvegarde.sql (voir docs/DEPLOIEMENT.md), puis relancer avec --sauvegarde-faite.');

            return self::FAILURE;
        }

        $this->newLine();
        $rollout->setContainer($this->laravel)->setCommand($this)->__invoke();
        $this->info('Données de production installées. Relancer ensuite : php artisan adjia:verifier-production');

        return self::SUCCESS;
    }
}
