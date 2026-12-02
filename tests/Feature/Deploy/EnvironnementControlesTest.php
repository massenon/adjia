<?php

namespace Tests\Feature\Deploy;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\EnvironnementControles;
use Illuminate\Support\Facades\File;

class EnvironnementControlesTest extends DeployTestCase
{
    private function sain(): void
    {
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://www.adjia-exemple.bj', 'app.key' => 'base64:cle-factice', 'app.demo' => false, 'session.secure' => true]);
    }

    private function controles(?array $extensions = null, ?string $php = null): array
    {
        return (new EnvironnementControles($this->fauxServeur(), $extensions, $php))->controles();
    }

    public function test_un_environnement_sain_ne_produit_aucun_avertissement()
    {
        $this->sain();

        foreach ($this->controles() as $controle) {
            $this->assertSame(Controle::OK, $controle->niveau, $controle->libelle . ' : ' . $controle->detail);
        }
    }

    public static function donneesDefaillantes(): array
    {
        return [
            'APP_ENV' => ['APP_ENV = production', function () { config(['app.env' => 'local']); }, Controle::BLOQUANT],
            'APP_DEBUG' => ['APP_DEBUG = false', function () { config(['app.debug' => true]); }, Controle::BLOQUANT],
            'APP_URL en http' => ['APP_URL en https', function () { config(['app.url' => 'http://www.adjia-exemple.bj']); }, Controle::BLOQUANT],
            'APP_URL locale' => ['APP_URL en https', function () { config(['app.url' => 'https://localhost']); }, Controle::BLOQUANT],
            'APP_KEY' => ['APP_KEY défini', function () { config(['app.key' => '']); }, Controle::BLOQUANT],
            'APP_DEMO' => ['Mode démonstration', function () { config(['app.demo' => true]); }, Controle::BLOQUANT],
            'cookies' => ['Cookies de session sécurisés', function () { config(['session.secure' => null]); }, Controle::AVERTISSEMENT],
        ];
    }

    #[DataProvider('donneesDefaillantes')]
    public function test_chaque_reglage_defaillant_est_signale(string $libelle, \Closure $casser, string $niveau)
    {
        $this->sain();
        $casser();

        $this->assertSame($niveau, $this->niveau($this->controles(), $libelle));
    }

    public function test_une_version_de_php_trop_ancienne_est_bloquante()
    {
        $this->sain();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($this->controles(null, '7.4.33'), 'Version de PHP'));
        $this->assertSame(Controle::OK, $this->niveau($this->controles(null, '8.3.0'), 'Version de PHP'));
    }

    public function test_une_extension_manquante_est_bloquante_et_nommee()
    {
        $this->sain();
        $controles = $this->controles(['bcmath', 'extension_factice_xyz']);

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Extensions PHP'));
        $this->assertStringContainsString('extension_factice_xyz', $this->detail($controles, 'Extensions PHP'));
        $this->assertStringNotContainsString('Extensions manquantes : bcmath', $this->detail($controles, 'Extensions PHP'));
    }

    public function test_la_liste_des_extensions_couvre_celles_demandees()
    {
        foreach (['bcmath', 'gd', 'mbstring', 'pdo_mysql', 'zip', 'intl', 'openssl', 'curl', 'fileinfo', 'xml', 'exif'] as $extension) {
            $this->assertContains($extension, EnvironnementControles::EXTENSIONS);
        }
    }

    public function test_un_dossier_absent_est_bloquant()
    {
        $this->sain();
        $chemins = $this->fauxServeur();
        File::deleteDirectory($this->racine . '/storage/logs');

        $this->assertSame(Controle::BLOQUANT, $this->niveau((new EnvironnementControles($chemins))->controles(), 'Dossier inscriptible : storage/logs'));
    }

    public function test_l_installeur_web_non_verrouille_est_bloquant()
    {
        $this->sain();
        $chemins = $this->fauxServeur();
        File::delete($this->racine . '/storage/installed');
        $controles = (new EnvironnementControles($chemins))->controles();

        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Installeur web verrouillé'));
        $this->assertStringContainsString('touch storage/installed', $this->detail($controles, 'Installeur web verrouillé'));
    }

    public function test_lien_et_caches_absents_sont_des_avertissements()
    {
        $this->sain();
        $chemins = $this->fauxServeur();
        File::deleteDirectory($this->racine . '/public/storage');
        File::delete([$this->racine . '/bootstrap/cache/config.php', $this->racine . '/bootstrap/cache/routes-v7.php', $this->racine . '/storage/framework/views/a.php']);
        $controles = (new EnvironnementControles($chemins))->controles();

        foreach (['Lien public/storage', 'Cache de configuration', 'Cache des routes', 'Cache des vues'] as $libelle) {
            $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, $libelle), $libelle);
        }
    }
}
