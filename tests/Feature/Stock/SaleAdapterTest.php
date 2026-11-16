<?php

namespace Tests\Feature\Stock;

use App\Http\Controllers\Frontend\CheckoutController;
use App\Models\Admin\Product;
use App\Models\Stock\Article;
use App\Models\Stock\Mouvement;
use App\Models\Stock\Unite;
use App\Services\Stock\SaleStockAdapter;
use App\Services\Stock\StockService;
use Database\Seeders\StockDefaultsSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\ShopTestCase;

/** Adaptateur de vente : sans régression du comportement historique (produits fabriqués sur commande, stock fictif 999). */
class SaleAdapterTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new StockDefaultsSeeder())->run();
    }

    private function articleLie(int $produitId, bool $suivi, string $stock = '10'): Article
    {
        $article = Article::create([
            'reference' => 'PF-' . $produitId, 'nom' => 'Produit fini', 'type' => 'produit_fini',
            'unite_stock_id' => Unite::where('code', 'piece')->value('id'), 'produit_id' => $produitId, 'suivre_ventes' => $suivi,
        ]);
        if ($stock !== '0') {
            app(StockService::class)->entree($article->id, DB::table('stock_emplacements')->where('code', 'atelier')->value('id'), $stock, 'entree_achat', ['cout' => 5000]);
        }

        return $article;
    }

    private function niveau(Article $article): string
    {
        return (string) DB::table('stock_niveaux')->where('article_id', $article->id)->sum('quantite');
    }

    public function test_un_produit_fabrique_sur_commande_n_est_pas_touche(): void
    {
        $produitId = $this->makeProduct();
        DB::table('products')->where('id', $produitId)->update(['Quantity' => 999]);
        $article = $this->articleLie($produitId, false);
        $commande = $this->makeOrder($this->makeUser());

        $this->addLine($commande, $produitId, 'Plaque', 2);
        app(CheckoutController::class)->subQtyProduct($produitId, 2);   // comportement historique du tunnel de commande

        $this->assertSame(997, Product::find($produitId)->Quantity);
        $this->assertSame(0, Mouvement::where('article_id', $article->id)->where('type', 'sortie_vente')->count());
        $this->assertEquals(10, $this->niveau($article));
    }

    public function test_un_produit_sans_article_lie_ne_cree_aucun_mouvement(): void
    {
        $this->addLine($this->makeOrder($this->makeUser()), $this->makeProduct(), 'Plaque', 1);

        $this->assertSame(0, Mouvement::where('type', 'sortie_vente')->count());
    }

    public function test_un_produit_suivi_sort_du_stock_par_le_journal(): void
    {
        $produitId = $this->makeProduct();
        $article = $this->articleLie($produitId, true);
        $commande = $this->makeOrder($this->makeUser());

        $ligne = $this->addLine($commande, $produitId, 'Plaque', 3);

        $this->assertEquals(7, $this->niveau($article));
        $mouvement = Mouvement::where('cle_idempotence', 'vente:ligne:' . $ligne->id)->firstOrFail();
        $this->assertSame('sortie_vente', $mouvement->type);
        $this->assertSame('-3.000', $mouvement->quantite);
        $this->assertSame('Commande ' . $commande->Order_Number, $mouvement->reference_document);

        // Idempotent : rejouer l'adaptateur n'écrit rien de plus.
        app(SaleStockAdapter::class)->enregistrerVente($ligne);
        $this->assertEquals(7, $this->niveau($article));
    }

    public function test_une_commande_annulee_restitue_le_stock_une_seule_fois(): void
    {
        $produitId = $this->makeProduct();
        $article = $this->articleLie($produitId, true);
        $commande = $this->makeOrder($this->makeUser());
        $this->addLine($commande, $produitId, 'Plaque', 3);

        $commande->update(['Order_Status' => ORDER_CANCELLED]);
        $this->assertEquals(10, $this->niveau($article));

        app(SaleStockAdapter::class)->restituerCommande($commande->refresh());
        $this->assertEquals(10, $this->niveau($article));
        $this->assertSame(1, Mouvement::where('type', 'retour')->count());
    }

    public function test_un_stock_insuffisant_ne_bloque_jamais_la_commande(): void
    {
        $produitId = $this->makeProduct();
        $article = $this->articleLie($produitId, true, '1');

        $ligne = $this->addLine($this->makeOrder($this->makeUser()), $produitId, 'Plaque', 5);

        $this->assertNotNull($ligne->id);
        $this->assertEquals(1, $this->niveau($article));
        $this->assertSame(0, Mouvement::where('type', 'sortie_vente')->count());
    }
}
