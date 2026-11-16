<?php

namespace Tests\Feature\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Categorie;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Unite;
use App\Models\User;
use App\Services\Stock\StockService;
use App\Services\Stock\StockSettings;
use App\Services\Stock\SupplierPriceService;
use Database\Seeders\StockDefaultsSeeder;
use Database\Seeders\StockPermissionsSeeder;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Crm\CrmTestCase;

/** Base des tests Stock : base *_test remise à zéro, unités et emplacements par défaut, administrateur Super Admin. */
abstract class StockTestCase extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app()->forgetInstance(StockSettings::class);
        $this->seed(StockDefaultsSeeder::class);
    }

    protected function adminStock(): User
    {
        $this->seed(StockPermissionsSeeder::class);

        return $this->superAdmin();
    }

    protected function atelier(): Emplacement
    {
        return Emplacement::where('code', 'atelier')->firstOrFail();
    }

    protected function magasin(): Emplacement
    {
        return Emplacement::where('code', 'magasin')->firstOrFail();
    }

    protected function unite(string $code = 'feuille'): Unite
    {
        return Unite::where('code', $code)->firstOrFail();
    }

    protected function article(array $attributs = []): Article
    {
        static $n = 0;
        $n++;

        return Article::create($attributs + [
            'reference' => 'ART-' . $n,
            'nom' => 'Article test ' . $n,
            'type' => 'matiere_premiere',
            'unite_stock_id' => $this->unite()->id,
            'unite_achat_id' => $this->unite()->id,
            'coefficient_achat' => 1,
        ]);
    }

    /** Article avec un stock initial dans l'atelier, valorisé à $cout FCFA l'unité. */
    protected function articleEnStock(string $quantite, int $cout = 1000, array $attributs = []): Article
    {
        $article = $this->article($attributs);
        if (bccomp($quantite, '0', 3) > 0) {
            app(StockService::class)->entree($article->id, $this->atelier()->id, $quantite, 'entree_achat', ['cout' => $cout]);
        }

        return $article->refresh();
    }

    protected function fournisseur(string $nom = 'Fournisseur test'): Fournisseur
    {
        return Fournisseur::create(['raison_sociale' => $nom, 'email' => 'fournisseur@exemple.test', 'whatsapp' => '+229 01 00 00 00 00']);
    }

    protected function prix(Article $article, Fournisseur $fournisseur, int $prix, array $extra = [])
    {
        return app(SupplierPriceService::class)->definir($article, $fournisseur, $extra + ['prix_unitaire' => $prix]);
    }

    protected function categorie(string $nom = 'Acrylique'): Categorie
    {
        return Categorie::firstOrCreate(['nom' => $nom]);
    }

    protected function total(Article $article): string
    {
        return app(\App\Services\Stock\StockLevelRepository::class)->total($article->id);
    }
}
