<?php

namespace App\Services\Compta;

use Illuminate\Support\Facades\DB;

/** Réglages de la comptabilité (table compta_parametres, éditables en administration). */
class ComptaSettings
{
    public const DEFAUTS = [
        'longueur_sequence' => '4',   // chiffres minimum du numéro d'écriture : VE-2026-0001
    ];

    private ?array $cache = null;

    /** @return array<string, string> */
    public function tous(): array
    {
        return $this->cache ??= array_replace(self::DEFAUTS, array_map('strval', DB::table('compta_parametres')->pluck('valeur', 'cle')->all()));
    }

    public function get(string $cle): string
    {
        return $this->tous()[$cle] ?? '';
    }

    /** @param array<string, ?string> $valeurs seules les clés connues sont enregistrées */
    public function enregistrer(array $valeurs): void
    {
        $lignes = [];
        foreach (array_intersect_key($valeurs, self::DEFAUTS) as $cle => $valeur) {
            $lignes[] = ['cle' => $cle, 'valeur' => (string) $valeur, 'created_at' => now(), 'updated_at' => now()];
        }
        if ($lignes !== []) {
            DB::table('compta_parametres')->upsert($lignes, ['cle'], ['valeur', 'updated_at']);
        }
        $this->cache = null;
    }

    public function longueurSequence(): int
    {
        return max(3, min(8, (int) $this->get('longueur_sequence')));
    }
}
