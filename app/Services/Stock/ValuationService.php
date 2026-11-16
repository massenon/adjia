<?php

namespace App\Services\Stock;

use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;

/**
 * Valorisation au coût moyen pondéré (CMP), en FCFA entiers par unité de stock.
 * Le CMP est recalculé à chaque entrée valorisée :
 *   CMP = (quantité avant × CMP avant + quantité entrée × coût d'entrée) ÷ (quantité avant + quantité entrée),
 * arrondi au franc (demi supérieur). Les sorties sont valorisées au CMP du moment et ne le modifient pas.
 */
class ValuationService
{
    public function nouveauCmp(int $cmpActuel, string $quantiteAvant, string $quantiteEntree, int $coutEntree): int
    {
        // Pas de stock (ou stock négatif) avant l'entrée : le nouveau coût devient la référence.
        if (! Qty::estPositif($quantiteAvant)) {
            return $coutEntree;
        }
        $numerateur = bcadd(bcmul($quantiteAvant, (string) $cmpActuel, 6), bcmul($quantiteEntree, (string) $coutEntree, 6), 6);
        $quotient = bcdiv($numerateur, bcadd($quantiteAvant, $quantiteEntree, 3), 6);

        return (int) bcadd($quotient, '0.5', 0);
    }

    /** Valeur totale du stock en FCFA (quantités positives × CMP, arrondi par ligne). */
    public function valeurTotale(): int
    {
        return (int) DB::table('stock_niveaux AS n')->join('stock_articles AS a', 'a.id', '=', 'n.article_id')
            ->where('n.quantite', '>', 0)->selectRaw('COALESCE(SUM(ROUND(n.quantite * a.cmp)), 0) AS valeur')->value('valeur');
    }

    /** @return array<string, int> valeur du stock par catégorie (libellé => FCFA), décroissante ; « Sans catégorie » regroupe le reste. */
    public function valeurParCategorie(): array
    {
        return DB::table('stock_niveaux AS n')->join('stock_articles AS a', 'a.id', '=', 'n.article_id')
            ->leftJoin('stock_categories AS c', 'c.id', '=', 'a.categorie_id')->where('n.quantite', '>', 0)
            ->groupBy('c.nom')->orderByDesc('valeur')
            ->selectRaw("COALESCE(c.nom, 'Sans catégorie') AS categorie, SUM(ROUND(n.quantite * a.cmp)) AS valeur")
            ->get()->filter(fn ($l) => (int) $l->valeur > 0)->pluck('valeur', 'categorie')->map(fn ($v) => (int) $v)->all();
    }
}
