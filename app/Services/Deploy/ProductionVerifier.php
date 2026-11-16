<?php

namespace App\Services\Deploy;

use App\Services\Deploy\Controles\BaseDeDonneesControles;
use App\Services\Deploy\Controles\ConfigurationControles;
use App\Services\Deploy\Controles\ContenuControles;
use App\Services\Deploy\Controles\EnvironnementControles;
use App\Services\Deploy\Controles\PlanificateurControles;
use App\Services\Deploy\Controles\ReferenceControles;
use App\Services\Deploy\Controles\SecuriteControles;

/** Exécute tous les contrôles avant l'ouverture du site (voir docs/DEPLOIEMENT.md). Lecture seule : rien n'est modifié. */
class ProductionVerifier
{
    /** @var Chemins */
    private $chemins;

    public function __construct(?Chemins $chemins = null)
    {
        $this->chemins = $chemins ?? new Chemins();
    }

    public function verifier(): Rapport
    {
        $familles = [
            new EnvironnementControles($this->chemins),
            new BaseDeDonneesControles($this->chemins),
            new ReferenceControles($this->chemins),
            new ConfigurationControles($this->chemins),
            new PlanificateurControles($this->chemins),
            new ContenuControles($this->chemins),
            new SecuriteControles($this->chemins),
        ];

        $controles = [];
        foreach ($familles as $famille) {
            $controles = array_merge($controles, $famille->controles());
        }

        return new Rapport($controles);
    }
}
