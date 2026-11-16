<?php

namespace Tests\Feature\Stock;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Stock\BonCommande;
use App\Services\Stock\PurchaseOrderService;
use App\Support\Admin\Menu;
use Database\Seeders\StockPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StockAuthorizationTest extends StockTestCase
{
    /** @return array<int, array{0: string, 1: string, 2: array}> */
    private function routes(): array
    {
        $article = $this->articleEnStock('5');
        $fournisseur = $this->fournisseur();
        $prix = $this->prix($article, $fournisseur, 1000);
        $service = app(PurchaseOrderService::class);
        $brouillon = $service->enregistrer(null, ['fournisseur_id' => $fournisseur->id], [['article_id' => $article->id, 'quantite' => '1', 'prix_unitaire' => 1000]], null);
        $inventaire = app(\App\Services\Stock\InventoryService::class)->ouvrir($this->atelier()->id, today()->toDateString(), null, null);

        return [
            ['get', 'admin.stock.dashboard', []],
            ['get', 'admin.stock.articles.index', []],
            ['get', 'admin.stock.articles.export', []],
            ['get', 'admin.stock.articles.import', []],
            ['post', 'admin.stock.articles.import.store', []],
            ['get', 'admin.stock.articles.modele', []],
            ['get', 'admin.stock.articles.create', []],
            ['post', 'admin.stock.articles.store', []],
            ['get', 'admin.stock.articles.show', [$article]],
            ['get', 'admin.stock.articles.edit', [$article]],
            ['put', 'admin.stock.articles.update', [$article]],
            ['put', 'admin.stock.articles.seuils', [$article]],
            ['delete', 'admin.stock.articles.destroy', [$article]],
            ['get', 'admin.stock.mouvements.index', []],
            ['post', 'admin.stock.mouvements.store', []],
            ['get', 'admin.stock.inventaires.index', []],
            ['post', 'admin.stock.inventaires.store', []],
            ['get', 'admin.stock.inventaires.show', [$inventaire]],
            ['put', 'admin.stock.inventaires.saisir', [$inventaire]],
            ['post', 'admin.stock.inventaires.valider', [$inventaire]],
            ['post', 'admin.stock.inventaires.annuler', [$inventaire]],
            ['get', 'admin.stock.nomenclatures.index', []],
            ['get', 'admin.stock.nomenclatures.create', []],
            ['post', 'admin.stock.nomenclatures.store', []],
            ['get', 'admin.stock.ordres.index', []],
            ['get', 'admin.stock.ordres.create', []],
            ['post', 'admin.stock.ordres.store', []],
            ['get', 'admin.stock.fournisseurs.index', []],
            ['get', 'admin.stock.fournisseurs.create', []],
            ['post', 'admin.stock.fournisseurs.store', []],
            ['get', 'admin.stock.fournisseurs.show', [$fournisseur]],
            ['get', 'admin.stock.fournisseurs.edit', [$fournisseur]],
            ['put', 'admin.stock.fournisseurs.update', [$fournisseur]],
            ['delete', 'admin.stock.fournisseurs.destroy', [$fournisseur]],
            ['post', 'admin.stock.prix.store', []],
            ['delete', 'admin.stock.prix.destroy', [$prix]],
            ['get', 'admin.stock.bons.index', []],
            ['get', 'admin.stock.bons.create', []],
            ['post', 'admin.stock.bons.store', []],
            ['get', 'admin.stock.bons.show', [$brouillon]],
            ['get', 'admin.stock.bons.edit', [$brouillon]],
            ['put', 'admin.stock.bons.update', [$brouillon]],
            ['delete', 'admin.stock.bons.destroy', [$brouillon]],
            ['get', 'admin.stock.bons.pdf', [$brouillon]],
            ['post', 'admin.stock.bons.emettre', [$brouillon]],
            ['post', 'admin.stock.bons.envoyer', [$brouillon]],
            ['post', 'admin.stock.bons.annuler', [$brouillon]],
            ['post', 'admin.stock.bons.recevoir', [$brouillon]],
            ['get', 'admin.stock.reappro.index', []],
            ['post', 'admin.stock.reappro.store', []],
            ['get', 'admin.stock.reglages.edit', []],
            ['put', 'admin.stock.reglages.update', []],
            ['post', 'admin.stock.reglages.categories.store', []],
            ['post', 'admin.stock.reglages.unites.store', []],
            ['post', 'admin.stock.reglages.emplacements.store', []],
            ['put', 'admin.stock.reglages.emplacements.update', [$this->atelier()]],
            ['get', 'admin.stock.recherche.articles', []],
        ];
    }

    public function test_visiteur_anonyme_redirige_vers_la_connexion(): void
    {
        foreach ($this->routes() as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('login'));
        }
    }

    public function test_utilisateur_non_admin_refuse_partout(): void
    {
        $routes = $this->routes();
        $this->actingAs($this->creerUtilisateur(0));

        foreach ($routes as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('front'));
        }
    }

    public function test_admin_sans_permission_stock_ou_achats_recoit_403_partout(): void
    {
        $routes = $this->routes();
        $this->actingAs($this->adminAvec(['product-list']));

        foreach ($routes as [$methode, $nom, $params]) {
            $this->json($methode, route($nom, $params))->assertForbidden();
        }
    }

    public function test_les_permissions_sont_distinctes_lecture_n_autorise_pas_l_ecriture(): void
    {
        $article = $this->articleEnStock('5');
        $this->actingAs($this->adminAvec(['stock-list', 'achats-list']));

        $this->get(route('admin.stock.articles.index'))->assertOk();
        $this->get(route('admin.stock.articles.show', $article))->assertOk();
        $this->getJson(route('admin.stock.articles.export'))->assertForbidden();
        $this->postJson(route('admin.stock.mouvements.store'), ['operation' => 'sortie'])->assertForbidden();
        $this->getJson(route('admin.stock.reappro.index'))->assertForbidden();
        $this->deleteJson(route('admin.stock.articles.destroy', $article))->assertForbidden();
        $this->assertSame('5.000', $this->total($article));
    }

    public function test_la_policy_refuse_les_actions_incompatibles_avec_l_etat_du_bon(): void
    {
        $article = $this->article();
        $service = app(PurchaseOrderService::class);
        $emis = $service->emettre($service->enregistrer(null, ['fournisseur_id' => $this->fournisseur()->id], [['article_id' => $article->id, 'quantite' => '1', 'prix_unitaire' => 1000]], null));
        $this->actingAs($this->adminStock());

        $this->getJson(route('admin.stock.bons.edit', $emis))->assertForbidden();
        $this->deleteJson(route('admin.stock.bons.destroy', $emis))->assertForbidden();
        $this->postJson(route('admin.stock.bons.emettre', $emis))->assertForbidden();
        $this->assertSame(BonCommande::ENVOYE, $emis->fresh()->statut);
    }

    public function test_toutes_les_routes_du_module_sont_protegees_par_auth_admin_permission_et_csrf(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.stock.'));
        $this->assertGreaterThan(50, $routes->count());

        foreach ($routes as $route) {
            $this->assertContains('auth', $route->middleware(), $route->getName());
            $this->assertContains('is_admin', $route->middleware(), $route->getName());
            $this->assertNotEmpty(preg_grep('/^permission:(stock|achats)-/', $route->middleware()), $route->getName() . ' sans permission');
            if (array_diff($route->methods(), ['GET', 'HEAD']) !== []) {
                $this->assertContains(VerifyCsrfToken::class, app('router')->gatherRouteMiddleware($route), $route->getName());
            }
        }
    }

    public function test_le_menu_depend_des_permissions(): void
    {
        $groupes = fn ($user) => collect((new Menu())->build($user, Request::create('/')))->pluck('label');

        $this->assertTrue($groupes($this->adminStock())->contains('Achats & stock'));
        $this->assertFalse($groupes($this->adminAvec(['product-list']))->contains('Achats & stock'));
        $items = collect((new Menu())->build($this->adminAvec(['stock-list']), Request::create('/')))->firstWhere('id', 'achats-stock')['items'];
        $this->assertSame(['Articles', 'Mouvements'], collect($items)->pluck('label')->all());
    }

    public function test_le_menu_affiche_le_badge_de_stock_bas(): void
    {
        $this->articleEnStock('1', 1000, ['seuil_minimum' => 5]);
        $this->actingAs($this->adminStock());

        $items = collect((new Menu())->build(auth()->user(), Request::create('/')))->firstWhere('id', 'achats-stock');

        $this->assertSame(1, $items['badge_count']);
        $this->assertSame(1, collect($items['items'])->firstWhere('label', 'À réapprovisionner')['badge_count']);
    }

    public function test_les_seeders_sont_idempotents(): void
    {
        $this->seed(StockPermissionsSeeder::class);
        $n = Permission::count();
        $unites = \App\Models\Stock\Unite::count();
        $this->seed(StockPermissionsSeeder::class);
        $this->seed(\Database\Seeders\StockDefaultsSeeder::class);
        $this->seed(\Database\Seeders\StockDefaultsSeeder::class);

        $this->assertSame($n, Permission::count());
        $this->assertSame($unites, \App\Models\Stock\Unite::count());
        $this->assertSame(2, \App\Models\Stock\Emplacement::count());
        $this->assertTrue(Role::findByName('Super Admin')->hasPermissionTo('achats-receive'));
    }

    public function test_le_jeu_de_demonstration_refuse_de_tourner_hors_local_et_test(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);
        (new \Database\Seeders\StockDemoSeeder())->run();
    }

    public function test_le_jeu_de_demonstration_est_idempotent_et_clairement_marque(): void
    {
        $this->seed(\Database\Seeders\StockDemoSeeder::class);
        $this->seed(\Database\Seeders\StockDemoSeeder::class);

        $this->assertSame(6, \App\Models\Stock\Article::count());
        $this->assertSame(0, \App\Models\Stock\Article::where('nom', 'not like', '%— démo')->count());
        $this->assertSame(4, \App\Models\Stock\Mouvement::count());
        $this->assertTrue(\App\Models\Stock\Fournisseur::where('raison_sociale', 'not like', '%démo%')->doesntExist());
    }
}
