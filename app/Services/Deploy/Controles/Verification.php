<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Chemins;
use App\Services\Deploy\Controle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Base des familles de contrôles : fabrique de résultats et accès sûr à la base. Un détail ne contient jamais de valeur secrète. */
abstract class Verification
{
    /** @var Chemins */
    protected $chemins;

    public function __construct(?Chemins $chemins = null)
    {
        $this->chemins = $chemins ?? new Chemins();
    }

    /** @return Controle[] */
    abstract public function controles(): array;

    abstract protected function groupe(): string;

    protected function ok(string $libelle, string $detail = ''): Controle
    {
        return new Controle($this->groupe(), $libelle, Controle::OK, $detail);
    }

    protected function info(string $libelle, string $detail = ''): Controle
    {
        return new Controle($this->groupe(), $libelle, Controle::INFO, $detail);
    }

    protected function avertir(string $libelle, string $detail = ''): Controle
    {
        return new Controle($this->groupe(), $libelle, Controle::AVERTISSEMENT, $detail);
    }

    protected function bloquer(string $libelle, string $detail = ''): Controle
    {
        return new Controle($this->groupe(), $libelle, Controle::BLOQUANT, $detail);
    }

    /** Résultat selon une condition : OK si vraie, sinon le niveau d'échec demandé. */
    protected function selon(bool $condition, string $niveauEchec, string $libelle, string $detailOk = '', string $detailEchec = ''): Controle
    {
        return $condition
            ? $this->ok($libelle, $detailOk)
            : new Controle($this->groupe(), $libelle, $niveauEchec, $detailEchec);
    }

    protected function baseJoignable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function table(string $nom): bool
    {
        return $this->baseJoignable() && Schema::hasTable($nom);
    }

    /** Liste courte « a, b, c (+N) » pour un détail. */
    protected function liste(array $elements, int $max = 8): string
    {
        $elements = array_values($elements);
        $texte = implode(', ', array_slice($elements, 0, $max));

        return count($elements) > $max ? $texte . ' (+' . (count($elements) - $max) . ')' : $texte;
    }
}
