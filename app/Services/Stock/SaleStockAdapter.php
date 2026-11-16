<?php

namespace App\Services\Stock;

use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Stock\Article;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Mouvement;
use Illuminate\Support\Facades\Log;

/**
 * Adaptateur entre la boutique et le journal de stock. Seuls les articles liés à un produit ET marqués « suivre les ventes »
 * sont concernés : les produits fabriqués sur commande (stock fictif de 999) ne sont pas touchés, et le décompte historique
 * de products.Quantity dans le tunnel de commande reste inchangé. Idempotent : la clé « vente:ligne:ID » n'écrit qu'une fois.
 */
class SaleStockAdapter
{
    public function __construct(private StockService $stock)
    {
    }

    /** Ligne de commande créée : sortie de stock « vente ». Un stock insuffisant ne bloque jamais la commande (alerte dans les journaux). */
    public function enregistrerVente(OrderDetails $ligne): void
    {
        $article = $this->articleSuivi($ligne);
        if ($article === null) {
            return;
        }
        $emplacement = $this->emplacement();
        if ($emplacement === 0) {
            Log::warning('stock.vente_sans_emplacement', ['article' => $article->reference]);

            return;
        }
        try {
            $this->stock->sortie($article->id, $emplacement, (string) $ligne->Quantity, Mouvement::SORTIE_VENTE, [
                'reference' => $this->referenceCommande($ligne->Order_Id), 'motif' => 'Vente en ligne', 'cle' => 'vente:ligne:' . $ligne->id,
            ]);
        } catch (StockInsuffisantException $e) {
            Log::warning('stock.vente_stock_insuffisant', ['article' => $article->reference, 'ligne' => $ligne->id, 'disponible' => $e->disponible, 'demande' => $e->demande]);
        }
    }

    /** Commande annulée ou retournée : les sorties « vente » déjà enregistrées reviennent en stock (une seule fois par ligne). */
    public function restituerCommande(Order $commande): void
    {
        foreach (OrderDetails::where('Order_Id', $commande->id)->get() as $ligne) {
            $sortie = Mouvement::where('cle_idempotence', 'vente:ligne:' . $ligne->id)->first();
            if ($sortie === null) {
                continue;
            }
            $this->stock->entree($sortie->article_id, $sortie->emplacement_id, ltrim((string) $sortie->quantite, '-'), Mouvement::RETOUR, [
                'reference' => $this->referenceCommande($commande->id, $commande->Order_Number), 'motif' => 'Commande annulée ou retournée', 'cle' => 'retour:ligne:' . $ligne->id,
            ]);
        }
    }

    /** Article suivi (lié au produit, « suivre les ventes », actif), ou null pour un produit fabriqué sur commande. */
    public function articleSuiviPourProduit(?int $produitId): ?Article
    {
        return $produitId ? Article::where('produit_id', $produitId)->where('suivre_ventes', true)->where('actif', true)->first() : null;
    }

    /**
     * Sortie de stock d'une vente de caisse depuis l'emplacement du point de vente. Un stock insuffisant ne bloque jamais
     * une vente déjà encaissée : l'écart est journalisé et renvoyé pour être signalé. Idempotent par $cle.
     *
     * @return array{article_id: ?int, avertissement: ?array<string, mixed>}
     */
    public function sortirPourCaisse(?int $produitId, string $quantite, ?int $emplacementId, string $cle, string $reference, ?int $userId): array
    {
        $article = $this->articleSuiviPourProduit($produitId);
        if ($article === null) {
            return ['article_id' => null, 'avertissement' => null];
        }
        if (! $emplacementId) {
            Log::warning('stock.caisse_sans_emplacement', ['article' => $article->reference]);

            return ['article_id' => $article->id, 'avertissement' => ['type' => 'stock_non_decompte', 'article' => $article->nom, 'detail' => 'Point de vente sans emplacement de stock.']];
        }
        try {
            $this->stock->sortie($article->id, $emplacementId, $quantite, Mouvement::SORTIE_VENTE, ['reference' => $reference, 'motif' => 'Vente en caisse', 'cle' => $cle, 'user_id' => $userId]);
        } catch (StockInsuffisantException $e) {
            Log::warning('stock.caisse_stock_insuffisant', ['article' => $article->reference, 'disponible' => $e->disponible, 'demande' => $e->demande]);

            return ['article_id' => $article->id, 'avertissement' => ['type' => 'stock_insuffisant', 'article' => $article->nom, 'disponible' => $e->disponible, 'demande' => $e->demande]];
        }

        return ['article_id' => $article->id, 'avertissement' => null];
    }

    /** Remise en stock d'un article retourné en caisse. Idempotent par $cle. */
    public function restituerPourCaisse(int $articleId, string $quantite, int $emplacementId, string $cle, string $reference, ?int $userId): void
    {
        $this->stock->entree($articleId, $emplacementId, $quantite, Mouvement::RETOUR, ['reference' => $reference, 'motif' => 'Retour en caisse', 'cle' => $cle, 'user_id' => $userId]);
    }

    private function articleSuivi(OrderDetails $ligne): ?Article
    {
        return $this->articleSuiviPourProduit($ligne->Product_Id ? (int) $ligne->Product_Id : null);
    }

    private function emplacement(): int
    {
        return (int) (Emplacement::where('par_defaut', true)->where('actif', true)->value('id') ?? Emplacement::where('actif', true)->orderBy('id')->value('id'));
    }

    private function referenceCommande(int $commandeId, ?string $numero = null): string
    {
        return 'Commande ' . ($numero ?? Order::whereKey($commandeId)->value('Order_Number') ?? $commandeId);
    }
}
