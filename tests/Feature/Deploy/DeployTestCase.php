<?php

namespace Tests\Feature\Deploy;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Base des tests de mise en production : base MySQL dédiée « *_test », chaque test est annulé en fin d'exécution,
 * et un faux serveur (dossiers temporaires) sert à simuler un environnement sain ou défaillant.
 */
abstract class DeployTestCase extends TestCase
{
    use DatabaseTransactions;

    /** @var string */
    protected $racine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName(), 'Ces tests doivent utiliser une base *_test.');
        $this->racine = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'adjia_deploy_' . uniqid();
    }

    protected function tearDown(): void
    {
        if ($this->racine !== null && is_dir($this->racine)) {
            File::deleteDirectory($this->racine);
        }
        parent::tearDown();
    }

    /** Faux serveur sain : dossiers inscriptibles, caches présents, lien public/storage, .htaccess complet, bundles à jour. */
    protected function fauxServeur(): \App\Services\Deploy\Chemins
    {
        $r = $this->racine;
        foreach (['storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/storage', 'public/uploaded_files/product_image', 'public/frontend/amerce/css', 'public/frontend/amerce/js', 'tools'] as $dossier) {
            File::ensureDirectoryExists($r . '/' . $dossier);
        }
        File::put($r . '/storage/installed', 'installé');
        File::put($r . '/bootstrap/cache/config.php', '<?php return [];');
        File::put($r . '/bootstrap/cache/routes-v7.php', '<?php');
        File::put($r . '/storage/framework/views/a.php', '<?php');
        File::put($r . '/public/.htaccess', "Header always set X-Content-Type-Options \"nosniff\"\nHeader always set Referrer-Policy \"strict-origin\"\nHeader always set X-Frame-Options \"SAMEORIGIN\"\n");
        File::put($r . '/tools/build-front.js', "const css = [\n    'css/a.css',\n];\nconst js = [\n    'js/a.js',\n];\n");
        File::put($r . '/public/frontend/amerce/css/a.css', 'a');
        File::put($r . '/public/frontend/amerce/js/a.js', 'a');
        touch($r . '/public/frontend/amerce/css/a.css', time() - 600);
        touch($r . '/public/frontend/amerce/js/a.js', time() - 600);
        File::put($r . '/public/frontend/amerce/css/front.min.css', 'a');
        File::put($r . '/public/frontend/amerce/js/front.min.js', 'a');
        File::put($r . '/.env.example', "APP_NAME=Laravel\nAPP_KEY=\nSTRIPE_SECRET=\n");

        return new \App\Services\Deploy\Chemins($r, $r . '/public', $r . '/storage', $r . '/bootstrap/cache');
    }

    /** Niveau d'un contrôle retrouvé par son libellé (ou un début de libellé). */
    protected function niveau(array $controles, string $libelle): string
    {
        foreach ($controles as $controle) {
            if (strpos($controle->libelle, $libelle) === 0) {
                return $controle->niveau;
            }
        }
        $this->fail('Contrôle introuvable : ' . $libelle);
    }

    /** Détail d'un contrôle retrouvé par son libellé. */
    protected function detail(array $controles, string $libelle): string
    {
        foreach ($controles as $controle) {
            if (strpos($controle->libelle, $libelle) === 0) {
                return $controle->detail;
            }
        }
        $this->fail('Contrôle introuvable : ' . $libelle);
    }
}
