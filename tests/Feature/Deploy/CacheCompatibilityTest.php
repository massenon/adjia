<?php

namespace Tests\Feature\Deploy;

use App\Http\Middleware\IsDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Garde-fous de « php artisan route:cache » et « config:cache » : aucune route à closure, aucun appel à env() hors de config/.
 */
class CacheCompatibilityTest extends TestCase
{
    public function test_aucune_route_n_est_une_closure()
    {
        $closures = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getActionName() === 'Closure' || $route->getAction('uses') instanceof \Closure) {
                $closures[] = implode('|', $route->methods()) . ' ' . $route->uri();
            }
        }

        $this->assertSame([], $closures, 'Routes à closure (route:cache échouerait) : ' . implode(', ', $closures));
    }

    public function test_aucun_appel_a_env_hors_du_dossier_config()
    {
        $fichiers = Finder::create()->files()->in([base_path('app'), base_path('routes'), base_path('resources/views'), base_path('database'), base_path('bootstrap')])
            ->name('*.php');

        $fautifs = [];
        foreach ($fichiers as $fichier) {
            if (preg_match('/(?<![A-Za-z0-9_>:$.])env\s*\(/', $fichier->getContents())) {
                $fautifs[] = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $fichier->getPathname());
            }
        }

        $this->assertSame([], $fautifs, 'env() hors config/ (config:cache le ferait retourner null) : ' . implode(', ', $fautifs));
    }

    public function test_le_mode_demonstration_se_lit_dans_la_configuration()
    {
        $suite = function () {
            return 'suite';
        };

        config(['app.demo' => false]);
        $this->assertSame('suite', (new IsDemo())->handle(Request::create('/'), $suite));

        config(['app.demo' => true]);
        $reponse = (new IsDemo())->handle(Request::create('/'), $suite);
        $this->assertSame(302, $reponse->getStatusCode());
    }

    public function test_les_redirections_des_anciennes_urls_conservent_leurs_adresses_et_leur_code_301()
    {
        foreach (['about-us' => '/a-propos', 'contact-us' => '/contact', 'product/all' => '/boutique', 'user/sign-in' => '/compte/connexion'] as $ancienne => $nouvelle) {
            $this->get('/' . $ancienne)->assertStatus(301)->assertRedirect($nouvelle);
        }
        $this->get('/product/single/mon-produit')->assertStatus(301)->assertRedirect(route('single.product', 'mon-produit'));
        $this->get('/category/search?q=horloge')->assertStatus(301)->assertRedirect(route('category.search', ['q' => 'horloge']));
        $this->get('/product/category/999999')->assertNotFound();
    }

    public function test_la_configuration_expose_les_cles_de_passerelles_et_d_ia_sans_env()
    {
        foreach (['services.fedapay.secret_key', 'services.kkiapay.private_key', 'chat.anthropic.key'] as $cle) {
            $this->assertTrue(\Illuminate\Support\Arr::has(config()->all(), $cle), $cle);
        }
        $this->assertArrayHasKey('paystack', config('legacy-gateways'));
        $this->assertIsBool(config('app.demo'));
    }
}
