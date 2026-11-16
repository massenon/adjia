<?php

namespace App\Services\Compta\Posters;

use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\Mouvement;

/**
 * Réception de marchandise d'un bon de commande fournisseur (un mouvement d'entrée de stock = une écriture) :
 * débit du compte de stock de l'article (HT, au coût de la réception), débit 4452 TVA récupérable si le bon porte une
 * TVA (par défaut non), crédit 401 Fournisseurs (auxiliaire du fournisseur). Journal AC.
 */
class ReceptionAchatPoster extends Poster
{
    public const EVENEMENT = 'reception';

    /** Null si le mouvement n'est pas une réception de bon de commande ou n'a aucune valeur. */
    public function construire(Mouvement $mouvement): ?EcritureAPoster
    {
        if ($mouvement->type !== Mouvement::ENTREE_ACHAT || $mouvement->reference_document === null) {
            return null;
        }
        $bon = BonCommande::with('fournisseur:id,raison_sociale')->where('numero', $mouvement->reference_document)->first();
        $article = Article::find($mouvement->article_id, ['id', 'nom', 'type']);
        $ht = (int) bcadd(bcmul((string) $mouvement->quantite, (string) (int) $mouvement->cout_unitaire, 6), '0.5', 0);
        if ($bon === null || $article === null || $ht <= 0) {
            return null;
        }

        $taux = (string) ($bon->tva_taux ?? '0');
        $tva = bccomp($taux, '0', 2) > 0 ? (int) bcadd(bcdiv(bcmul((string) $ht, $taux, 6), '100', 6), '0.5', 0) : 0;
        $libelle = 'Réception ' . $bon->numero . ' : ' . $article->nom . ' - ' . $bon->fournisseur->raison_sociale;
        $tiers = ['type' => 'fournisseur', 'id' => (int) $bon->fournisseur_id, 'nom' => $bon->fournisseur->raison_sociale];

        $e = new EcritureAPoster('AC', $mouvement->date_mouvement, $bon->numero, $libelle, 'stock_mouvement', $mouvement->id, self::EVENEMENT);
        $e->ligne($this->mapping->code('stock.' . $article->type), $libelle, $ht, 0, null, 'Stock : ' . (Article::TYPES[$article->type] ?? $article->type));
        $e->ligne($this->mapping->code('tva.deductible'), 'TVA récupérable ' . $bon->numero, $tva, 0, null, 'TVA récupérable sur achats');
        $e->ligne($this->mapping->code('fournisseur'), $libelle, 0, $ht + $tva, $tiers, 'Fournisseurs');

        return $e;
    }
}
