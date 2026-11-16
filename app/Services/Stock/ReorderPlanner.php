<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Support\Stock\Qty;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Liste « À réapprovisionner » : articles actifs sous leur seuil minimum ou leur point de commande.
 * Quantité suggérée = cible − stock − déjà en commande (cible = quantité cible, à défaut point de commande ou seuil).
 * Les commandes en brouillon, envoyées ou reçues partiellement comptent comme « en commande ».
 */
class ReorderPlanner
{
    public function __construct(private SupplierPriceService $prix)
    {
    }

    /**
     * @return Collection<int, array{article: Article, total: string, etat: string, en_commande: string, suggere: string, quantite_achat: string,
     *     prix: ?\App\Models\Stock\FournisseurArticle, fournisseur: ?\App\Models\Stock\Fournisseur, total_ligne: ?int}>
     */
    public function propositions(): Collection
    {
        $enCommande = DB::table('stock_bon_commande_lignes AS l')->join('stock_bons_commande AS b', 'b.id', '=', 'l.bon_commande_id')
            ->whereIn('b.statut', BonCommande::OUVERTS)->groupBy('l.article_id')
            ->selectRaw('l.article_id, SUM((l.quantite_commandee - l.quantite_recue) * l.coefficient) AS quantite')->pluck('quantite', 'article_id');

        return Article::enAlerte()->avecTotal()->with(['uniteStock', 'uniteAchat', 'fournisseurs.fournisseur'])->orderBy('stock_articles.nom')->get()
            ->map(function (Article $article) use ($enCommande) {
                $total = Qty::norm((string) $article->stock_total);
                $commande = Qty::norm((string) ($enCommande[$article->id] ?? '0'));
                $cible = Qty::max(Qty::max((string) $article->quantite_cible, (string) $article->point_commande), (string) $article->seuil_minimum);
                $suggere = Qty::max('0.000', Qty::sub(Qty::sub($cible, $total), $commande));
                $prix = $this->prix->retenu($article->fournisseurs);
                $quantiteAchat = Qty::estPositif($suggere) ? $this->enUnitesAchat($article, $suggere, $prix?->quantite_minimale) : '0.000';

                return [
                    'article' => $article,
                    'total' => $total,
                    'etat' => $article->etatPour($total),
                    'en_commande' => $commande,
                    'suggere' => $suggere,
                    'quantite_achat' => $quantiteAchat,
                    'prix' => $prix,
                    'fournisseur' => $prix?->fournisseur,
                    'total_ligne' => $prix ? Qty::valeur($quantiteAchat, (int) $prix->prix_unitaire) : null,
                ];
            })->values();
    }

    /**
     * Propositions commandables regroupées par fournisseur (clé = id du fournisseur).
     *
     * @return Collection<int, Collection<int, array>>
     */
    public function parFournisseur(?array $articleIds = null): Collection
    {
        return $this->propositions()
            ->filter(fn ($p) => $p['fournisseur'] !== null && Qty::estPositif($p['quantite_achat']) && ($articleIds === null || in_array($p['article']->id, $articleIds, true)))
            ->groupBy(fn ($p) => $p['fournisseur']->id);
    }

    /** Quantité de stock convertie en unités d'achat, arrondie au-dessus à 3 décimales, au moins la quantité minimale du fournisseur. */
    private function enUnitesAchat(Article $article, string $quantiteStock, ?string $minimale): string
    {
        $coefficient = (string) $article->coefficient_achat;
        $achat = bcdiv($quantiteStock, $coefficient, 3);
        if (Qty::cmp(bcmul($achat, $coefficient, 3), $quantiteStock) < 0) {
            $achat = bcadd($achat, '0.001', 3);
        }

        return $minimale !== null ? Qty::max($achat, Qty::norm($minimale)) : $achat;
    }
}
