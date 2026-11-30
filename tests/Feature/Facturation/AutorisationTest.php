<?php

namespace Tests\Feature\Facturation;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Services\Facturation\PaymentService;
use App\Support\Admin\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class AutorisationTest extends FacturationTestCase
{
    /** @return array<int, array{0: string, 1: string, 2: array}> */
    private function routes(): array
    {
        $brouillon = $this->brouillon();
        $facture = $this->factureEmise();
        app(PaymentService::class)->enregistrer($facture, ['montant' => 1000, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'], null);
        $paiement = Paiement::first();

        return [
            ['get', 'admin.facturation.dashboard', []],
            ['get', 'admin.facturation.parametres.edit', []],
            ['put', 'admin.facturation.parametres.update', []],
            ['get', 'admin.facturation.recherche.clients', []],
            ['get', 'admin.facturation.recherche.produits', []],
            ['get', 'admin.facturation.documents.index', ['factures']],
            ['get', 'admin.facturation.documents.export', ['factures']],
            ['get', 'admin.facturation.documents.create', ['devis']],
            ['post', 'admin.facturation.documents.store', ['devis']],
            ['get', 'admin.facturation.documents.show', [$facture]],
            ['get', 'admin.facturation.documents.edit', [$brouillon]],
            ['put', 'admin.facturation.documents.update', [$brouillon]],
            ['delete', 'admin.facturation.documents.destroy', [$brouillon]],
            ['get', 'admin.facturation.documents.pdf', [$facture]],
            ['post', 'admin.facturation.documents.dupliquer', [$facture]],
            ['post', 'admin.facturation.documents.emettre', [$brouillon]],
            ['post', 'admin.facturation.documents.decision', [$facture, 'accepte']],
            ['post', 'admin.facturation.documents.convertir', [$facture]],
            ['post', 'admin.facturation.documents.avoir', [$facture]],
            ['post', 'admin.facturation.documents.envoyer', [$facture]],
            ['post', 'admin.facturation.documents.relancer', [$facture, 'email']],
            ['post', 'admin.facturation.paiements.store', [$facture]],
            ['delete', 'admin.facturation.paiements.destroy', [$facture, $paiement]],
        ];
    }

    public function test_visiteur_anonyme_redirige_vers_la_connexion()
    {
        foreach ($this->routes() as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('login'));
        }
    }

    public function test_utilisateur_non_admin_refuse_partout()
    {
        $routes = $this->routes();
        $this->actingAs($this->creerUtilisateur(0));

        foreach ($routes as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('front'));
        }
        $this->assertSame(0, Paiement::where('montant', '!=', 1000)->count());
    }

    public function test_admin_sans_permission_facturation_recoit_403_partout()
    {
        $routes = $this->routes();
        $this->actingAs($this->adminAvec(['product-list']));

        foreach ($routes as [$methode, $nom, $params]) {
            $this->json($methode, route($nom, $params))->assertForbidden();
        }
    }

    public function test_les_permissions_sont_distinctes_lecture_n_autorise_pas_l_ecriture()
    {
        $facture = $this->factureEmise();
        $brouillon = $this->brouillon();
        $this->actingAs($this->adminAvec(['facturation-list']));

        $this->get(route('admin.facturation.documents.index', 'factures'))->assertOk();
        $this->get(route('admin.facturation.documents.show', $facture))->assertOk();
        $this->getJson(route('admin.facturation.documents.export', 'factures'))->assertForbidden();
        $this->postJson(route('admin.facturation.paiements.store', $facture), ['montant' => 10, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'])->assertForbidden();
        $this->postJson(route('admin.facturation.documents.emettre', $brouillon))->assertForbidden();
        $this->deleteJson(route('admin.facturation.documents.destroy', $brouillon))->assertForbidden();
        $this->assertNull($brouillon->fresh()->numero);
    }

    public function test_la_policy_refuse_la_modification_d_un_document_emis_meme_avec_la_permission()
    {
        $facture = $this->factureEmise();
        $this->actingAs($this->adminFacturation());

        $this->putJson(route('admin.facturation.documents.update', $facture), ['client_nom' => 'X', 'lignes' => [$this->ligne()]])->assertForbidden();
        $this->getJson(route('admin.facturation.documents.edit', $facture))->assertForbidden();
        $this->deleteJson(route('admin.facturation.documents.destroy', $facture))->assertForbidden();
        $this->assertSame('Client Test', $facture->fresh()->client_nom);
        $this->assertDatabaseHas('fact_documents', ['id' => $facture->id]);
    }

    public function test_toutes_les_routes_du_module_sont_protegees_par_auth_admin_permission_et_csrf()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.facturation.'));
        $this->assertGreaterThan(20, $routes->count());

        foreach ($routes as $route) {
            $this->assertContains('auth', $route->middleware(), $route->getName());
            $this->assertContains('is_admin', $route->middleware(), $route->getName());
            $this->assertNotEmpty(preg_grep('/^permission:facturation-/', $route->middleware()), $route->getName() . ' sans permission');
            if (array_diff($route->methods(), ['GET', 'HEAD']) !== []) {
                $this->assertContains(VerifyCsrfToken::class, app('router')->gatherRouteMiddleware($route), $route->getName());
            }
        }
    }

    public function test_le_menu_facturation_depend_des_permissions()
    {
        $menu = fn ($user) => collect((new Menu())->build($user, Request::create('/')))->pluck('items')->flatten(1)->pluck('label');

        $this->assertTrue($menu($this->adminFacturation())->contains('Facturation pro forma'));
        $this->assertFalse($menu($this->adminAvec(['product-list']))->contains('Facturation pro forma'));
    }

    public function test_les_seeders_sont_idempotents()
    {
        $this->seed(\Database\Seeders\FacturationPermissionsSeeder::class);
        $n = \Spatie\Permission\Models\Permission::count();
        $this->seed(\Database\Seeders\FacturationPermissionsSeeder::class);

        $this->assertSame($n, \Spatie\Permission\Models\Permission::count());
        $this->assertTrue(\Spatie\Permission\Models\Role::findByName('Super Admin')->hasPermissionTo('facturation-export'));
    }
}
