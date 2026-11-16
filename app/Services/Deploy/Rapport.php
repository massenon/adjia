<?php

namespace App\Services\Deploy;

/** Ensemble des contrôles, comptage par niveau et code de sortie. */
class Rapport
{
    /** @var Controle[] */
    private $controles;

    /** @param Controle[] $controles */
    public function __construct(array $controles)
    {
        $this->controles = array_values($controles);
    }

    /** @return Controle[] */
    public function controles(): array
    {
        return $this->controles;
    }

    public function nombre(string $niveau): int
    {
        return count(array_filter($this->controles, function (Controle $c) use ($niveau) {
            return $c->niveau === $niveau;
        }));
    }

    /** Code de sortie : 1 s'il y a un bloquant (ou un avertissement en mode strict), sinon 0. */
    public function codeSortie(bool $strict = false): int
    {
        return $this->nombre(Controle::BLOQUANT) > 0 || ($strict && $this->nombre(Controle::AVERTISSEMENT) > 0) ? 1 : 0;
    }

    public function toArray(bool $strict = false): array
    {
        return [
            'strict' => $strict,
            'pret' => $this->codeSortie($strict) === 0,
            'resume' => [
                Controle::OK => $this->nombre(Controle::OK),
                Controle::INFO => $this->nombre(Controle::INFO),
                Controle::AVERTISSEMENT => $this->nombre(Controle::AVERTISSEMENT),
                Controle::BLOQUANT => $this->nombre(Controle::BLOQUANT),
            ],
            'controles' => array_map(function (Controle $c) {
                return $c->toArray();
            }, $this->controles),
        ];
    }
}
