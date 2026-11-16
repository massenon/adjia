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

    private function articleSuivi(OrderDetails $ligne): ?Article
    {
        return $ligne->Product_Id ? Article::where('produit_id', $ligne->Product_Id)->where('suivre_ventes', true)->where('actif', true)->first() : null;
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
