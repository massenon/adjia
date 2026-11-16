<?php

namespace App\Services\Facturation;

use App\Support\Facturation\Decimals;
use InvalidArgumentException;

/**
 * Calcul des totaux d'un document, en entiers FCFA, sans nombre à virgule flottante. Seule source de calcul :
 * le serveur recalcule toujours à l'enregistrement et à l'émission (le calcul du navigateur n'est qu'un aperçu).
 *
 * Règles d'arrondi (au franc, demi supérieur) :
 *  - total HT d'une ligne = quantité × prix unitaire × (1 − remise %), arrondi une seule fois ;
 *  - TVA = somme des lignes d'un même taux × taux, arrondie une seule fois par taux ;
 *  - TTC = HT + TVA. Sans TVA (régime non assujetti), tous les taux valent 0.
 */
class TotalsCalculator
{
    public const QUANTITE_MAX = '1000000';
    public const PRIX_MAX = 9999999999;

    /**
     * @param  array<int, array{quantite: mixed, prix_unitaire: mixed, remise?: mixed, tva_taux?: mixed}>  $lignes
     * @return array{lignes: array<int, array{brut: int, total_ht: int, tva_taux: string}>, sous_total_brut: int, remise_total: int, total_ht: int, tva: array<string, array{base: int, montant: int}>, total_tva: int, total_ttc: int}
     */
    public function calculer(array $lignes, bool $tvaActive = true): array
    {
        $resultLignes = [];
        $brutTotal = 0;
        $htTotal = 0;
        $bases = [];

        foreach (array_values($lignes) as $i => $l) {
            $quantite = Decimals::scaled($l['quantite'] ?? 0, 3);
            $prix = (int) ($l['prix_unitaire'] ?? 0);
            $remise = Decimals::scaled($l['remise'] ?? 0, 2);
            $tvaBp = $tvaActive ? Decimals::scaled($l['tva_taux'] ?? 0, 2) : 0;
            if ($quantite < 0 || $remise < 0 || $remise > 10000 || $tvaBp < 0 || $tvaBp > 10000 || abs($prix) > self::PRIX_MAX
                || $quantite > Decimals::scaled(self::QUANTITE_MAX, 3)) {
                throw new InvalidArgumentException('Ligne ' . ($i + 1) . ' : quantité, prix, remise ou taux hors limites.');
            }

            $brut = Decimals::produit($quantite, $prix, 1000);
            $net = Decimals::diviser(bcmul(bcmul((string) $quantite, (string) $prix), (string) (10000 - $remise)), '10000000');
            $cle = Decimals::texte($tvaBp, 2);
            $bases[$cle] = ($bases[$cle] ?? 0) + $net;
            $brutTotal += $brut;
            $htTotal += $net;
            $resultLignes[$i] = ['brut' => $brut, 'total_ht' => $net, 'tva_taux' => $cle];
        }

        ksort($bases, SORT_NUMERIC);
        $tva = [];
        $tvaTotal = 0;
        foreach ($bases as $taux => $base) {
            $montant = Decimals::produit($base, Decimals::scaled($taux, 2), 10000);
            $tva[$taux] = ['base' => $base, 'montant' => $montant];
            $tvaTotal += $montant;
        }

        return [
            'lignes' => $resultLignes,
            'sous_total_brut' => $brutTotal,
            'remise_total' => $brutTotal - $htTotal,
            'total_ht' => $htTotal,
            'tva' => $tva,
            'total_tva' => $tvaTotal,
            'total_ttc' => $htTotal + $tvaTotal,
        ];
    }
}
