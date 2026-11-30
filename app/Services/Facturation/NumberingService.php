<?php

namespace App\Services\Facturation;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Numérotation séquentielle SANS TROU, par type et par année : « PRO-2026-0001 ».
 *
 * Le compteur est lu avec un verrou de ligne (SELECT … FOR UPDATE) et incrémenté dans la transaction qui
 * attribue le numéro au document : si cette transaction échoue, le compteur est annulé avec elle, donc aucun
 * numéro n'est « consommé ». Deux émissions simultanées sont sérialisées par le verrou.
 * Un brouillon n'a pas de numéro : il est attribué à l'émission.
 */
class NumberingService
{
    public function __construct(private Parametres $parametres)
    {
    }

    /**
     * Le préfixe vient des paramètres de facturation, sauf si l'appelant en fournit un (autres modules : bons de commande, ordres de fabrication).
     *
     * @return array{numero: string, annee: int, sequence: int}
     */
    public function prochain(string $type, ?int $annee = null, ?string $prefixe = null): array
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('La numérotation doit être appelée dans la transaction d’émission du document.');
        }
        $annee ??= (int) now()->format('Y');

        $compteur = fn () => DB::table('fact_compteurs')->where('type', $type)->where('annee', $annee)->lockForUpdate()->first();
        $ligne = $compteur();
        if ($ligne === null) {
            DB::table('fact_compteurs')->insertOrIgnore(['type' => $type, 'annee' => $annee, 'derniere_valeur' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $ligne = $compteur();
        }

        $sequence = $ligne->derniere_valeur + 1;
        DB::table('fact_compteurs')->where('id', $ligne->id)->update(['derniere_valeur' => $sequence, 'updated_at' => now()]);

        return [
            'numero' => ($prefixe ?? $this->parametres->prefixe($type)) . '-' . $annee . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'annee' => $annee,
            'sequence' => $sequence,
        ];
    }
}
