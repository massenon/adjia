<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

class AutorisationTest extends CrmTestCase
{
    /** @return array<string, array{0:string,1:string,2:array}> méthode, nom de route, paramètres */
    private function routes(): array
    {
        $client = Client::factory()->create();
        $opp = Opportunite::factory()->create(['client_id' => $client->id]);
        $relance = Relance::factory()->create(['client_id' => $client->id]);

        return [
            ['get', 'admin.crm.dashboard', []],
            ['get', 'admin.crm.clients.index', []],
            ['get', 'admin.crm.clients.recherche', []],
            ['get', 'admin.crm.clients.export', []],
            ['get', 'admin.crm.clients.import.modele', []],
            ['post', 'admin.crm.clients.import', []],
            ['post', 'admin.crm.clients.store', []],
            ['get', 'admin.crm.clients.show', [$client]],
            ['put', 'admin.crm.clients.update', [$client]],
            ['delete', 'admin.crm.clients.destroy', [$client]],
            ['post', 'admin.crm.clients.interactions.store', [$client]],
            ['get', 'admin.crm.opportunites.index', []],
            ['post', 'admin.crm.opportunites.store', []],
            ['put', 'admin.crm.opportunites.update', [$opp]],
            ['patch', 'admin.crm.opportunites.etape', [$opp]],
            ['delete', 'admin.crm.opportunites.destroy', [$opp]],
            ['get', 'admin.crm.relances.index', []],
            ['post', 'admin.crm.relances.store', []],
            ['post', 'admin.crm.relances.fait', [$relance]],
            ['post', 'admin.crm.relances.annuler', [$relance]],
            ['delete', 'admin.crm.relances.destroy', [$relance]],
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
        $this->actingAs($this->creerUtilisateur(0));

        foreach ($this->routes() as [$methode, $nom, $params]) {
            $reponse = $this->{$methode}(route($nom, $params));
            $reponse->assertRedirect(route('front'));
            $this->assertStringNotContainsString('Awa', (string) $reponse->getContent());
        }
        $this->assertDatabaseCount('crm_clients', 1);
    }

    public function test_admin_sans_permission_crm_recoit_403_partout()
    {
        $this->actingAs($this->adminAvec(['product-list']));

        foreach ($this->routes() as [$methode, $nom, $params]) {
            // Requêtes JSON : la page d'erreur HTML dépend des réglages du site, absents de la base de test.
            $this->json($methode, route($nom, $params))->assertForbidden();
        }
        $this->assertDatabaseCount('crm_clients', 1);
    }

    public function test_permission_de_lecture_seule_n_autorise_pas_l_ecriture_ni_l_export()
    {
        $client = $this->client();
        $this->actingAs($this->adminAvec(['crm-client-list']));

        $this->get(route('admin.crm.clients.index'))->assertOk();
        $this->getJson(route('admin.crm.clients.show', $client))->assertOk();
        $this->postJson(route('admin.crm.clients.store'), $this->donneesClient())->assertForbidden();
        $this->putJson(route('admin.crm.clients.update', $client), $this->donneesClient())->assertForbidden();
        $this->deleteJson(route('admin.crm.clients.destroy', $client))->assertForbidden();
        $this->getJson(route('admin.crm.clients.export'))->assertForbidden();
        $this->postJson(route('admin.crm.clients.import'))->assertForbidden();
    }

    public function test_toutes_les_routes_d_ecriture_passent_par_le_middleware_csrf()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.crm.'));
        $this->assertGreaterThan(15, $routes->count());

        foreach ($routes as $route) {
            $middlewares = app('router')->gatherRouteMiddleware($route);
            $this->assertContains('auth', $route->middleware(), $route->getName());
            $this->assertContains('is_admin', $route->middleware(), $route->getName());
            if (array_diff($route->methods(), ['GET', 'HEAD']) !== []) {
                $this->assertContains(VerifyCsrfToken::class, $middlewares, $route->getName());
            }
        }
    }
}
