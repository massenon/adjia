<?php

namespace App\Services\Deploy;

/** Résultat d'un contrôle de mise en production. */
class Controle
{
    public const OK = 'ok';
    public const INFO = 'information';
    public const AVERTISSEMENT = 'avertissement';
    public const BLOQUANT = 'bloquant';

    /** @var string */
    public $groupe;
    /** @var string */
    public $libelle;
    /** @var string */
    public $niveau;
    /** @var string */
    public $detail;

    public function __construct(string $groupe, string $libelle, string $niveau, string $detail = '')
    {
        $this->groupe = $groupe;
        $this->libelle = $libelle;
        $this->niveau = $niveau;
        $this->detail = $detail;
    }

    public function toArray(): array
    {
        return ['groupe' => $this->groupe, 'controle' => $this->libelle, 'niveau' => $this->niveau, 'detail' => $this->detail];
    }
}
