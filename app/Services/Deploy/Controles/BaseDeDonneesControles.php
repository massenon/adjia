<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Controle;
use Illuminate\Support\Facades\DB;

/** Connexion à la base et état des migrations. */
class BaseDeDonneesControles extends Verification
{
    protected function groupe(): string
    {
        return 'Base de données';
    }

    public function controles(): array
    {
        if (! $this->baseJoignable()) {
            return [$this->bloquer('Base de données joignable', 'Connexion impossible : vérifier DB_HOST, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env.')];
        }

        $resultats = [$this->ok('Base de données joignable', 'Base « ' . DB::connection()->getDatabaseName() . ' ».')];

        $migrator = app('migrator');
        $depot = $migrator->getRepository();
        if (! $depot->repositoryExists()) {
            $resultats[] = $this->bloquer('Migrations à jour', 'Aucune migration appliquée : php artisan migrate --force.');

            return $resultats;
        }

        $fichiers = array_keys($migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')])));
        $manquantes = array_values(array_diff($fichiers, $depot->getRan()));
        $resultats[] = $this->selon($manquantes === [], Controle::BLOQUANT, 'Migrations à jour', count($fichiers) . ' migrations appliquées.', count($manquantes) . ' migration(s) en attente : php artisan migrate --force (' . $this->liste($manquantes, 3) . ').');

        return $resultats;
    }
}
