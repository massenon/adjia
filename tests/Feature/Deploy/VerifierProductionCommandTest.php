<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\ReferenceControles;
use App\Services\Deploy\ProductionVerifier;
use Database\Seeders\ProductionRolloutSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VerifierProductionCommandTest extends DeployTestCase
{
    private const SECRET = 'valeur-factice-ne-pas-afficher';

    /** Serveur et configuration sains (aucun bloquant) ; l'avertissement du cron reste présent faute de planificateur. */
    private function etatSansBloquant(): void
    {
        $chemins = $this->fauxServeur();
        $this->app->bind(ProductionVerifier::class, function () use ($chemins) {
            return new ProductionVerifier($chemins);
        });
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://www.adjia-exemple.bj', 'app.key' => 'base64:cle-factice', 'app.demo' => false]);
        (new ProductionRolloutSeeder())->forcerContenu()->__invoke();
        // Après le rollout (il lit ces réglages) : le faux serveur ne contient pas les médias de l'atelier.
        config(['atelier.photos' => [], 'atelier.videos' => []]);
        foreach (ReferenceControles::MENUS_STATIQUES as $slug) {
            DB::table('menus')->updateOrInsert(['slug' => $slug], ['en_name' => $slug, 'fr_name' => $slug, 'is_static' => 1, 'status' => 1]);
        }
    }

    private function rapportJson(array $options = []): array
    {
        $code = Artisan::call('adjia:verifier-production', ['--json' => true] + $options);

        return [$code, json_decode(Artisan::output(), true)];
    }

    public function test_une_installation_de_developpement_est_refusee_avec_un_rapport_lisible()
    {
        $this->app->bind(ProductionVerifier::class, function () {
            return new ProductionVerifier($this->fauxServeur());
        });

        $code = Artisan::call('adjia:verifier-production');
        $sortie = Artisan::output();

        $this->assertSame(1, $code);
        $this->assertStringContainsString('[BLOQUANT', $sortie);
        $this->assertStringContainsString('APP_ENV = production', $sortie);
        $this->assertStringContainsString('Environnement', $sortie);
        $this->assertStringContainsString('Résumé :', $sortie);
        $this->assertStringContainsString('Ouverture déconseillée', $sortie);
    }

    public function test_sans_bloquant_le_code_de_sortie_est_zero_et_le_mode_strict_le_passe_a_un()
    {
        $this->etatSansBloquant();

        $code = Artisan::call('adjia:verifier-production');
        $sortie = Artisan::output();
        $this->assertSame(0, $code, $sortie);
        $this->assertStringContainsString('[AVERTISSEMENT', $sortie);
        $this->assertStringContainsString('Le site peut être ouvert', $sortie);

        $codeStrict = Artisan::call('adjia:verifier-production', ['--strict' => true]);
        $this->assertSame(1, $codeStrict);
        $this->assertStringContainsString('Mode strict', Artisan::output());
    }

    public function test_la_sortie_json_est_valide_et_complete()
    {
        $this->etatSansBloquant();

        [$code, $json] = $this->rapportJson();
        $this->assertSame(0, $code);
        $this->assertTrue($json['pret']);
        $this->assertFalse($json['strict']);
        $this->assertSame(0, $json['resume'][Controle::BLOQUANT]);
        $this->assertGreaterThan(0, $json['resume'][Controle::AVERTISSEMENT]);
        $this->assertSame(count($json['controles']), array_sum($json['resume']));
        $this->assertSame(['groupe', 'controle', 'niveau', 'detail'], array_keys($json['controles'][0]));

        [$codeStrict, $jsonStrict] = $this->rapportJson(['--strict' => true]);
        $this->assertSame(1, $codeStrict);
        $this->assertTrue($jsonStrict['strict']);
        $this->assertFalse($jsonStrict['pret']);
    }

    public function test_la_sortie_json_signale_les_bloquants()
    {
        $this->app->bind(ProductionVerifier::class, function () {
            return new ProductionVerifier($this->fauxServeur());
        });

        [$code, $json] = $this->rapportJson();

        $this->assertSame(1, $code);
        $this->assertFalse($json['pret']);
        $this->assertGreaterThan(0, $json['resume'][Controle::BLOQUANT]);
    }

    public function test_aucun_secret_ni_mot_de_passe_n_est_affiche()
    {
        $this->etatSansBloquant();
        config([
            'services.fedapay' => ['public_key' => self::SECRET, 'secret_key' => self::SECRET, 'webhook_secret' => null, 'environment' => 'sandbox'],
            'services.kkiapay' => ['public_key' => self::SECRET, 'private_key' => self::SECRET, 'secret' => self::SECRET, 'sandbox' => true],
            'chat.anthropic.key' => self::SECRET, 'app.key' => 'base64:' . self::SECRET, 'database.connections.mysql.password' => self::SECRET . '-bd',
        ]);
        DB::table('users')->insert(['name' => 'Gérant', 'email' => 'gerant-prive@adjia-exemple.bj', 'password' => Hash::make('qwerty'), 'is_admin' => 1]);

        Artisan::call('adjia:verifier-production');
        $texte = Artisan::output();
        Artisan::call('adjia:verifier-production', ['--json' => true]);
        $json = Artisan::output();

        foreach ([$texte, $json] as $sortie) {
            $this->assertStringNotContainsString(self::SECRET, $sortie);
            $this->assertStringNotContainsString('qwerty', $sortie);
            $this->assertStringNotContainsString('gerant-prive@', $sortie);
        }
        $this->assertStringContainsString('Mots de passe administrateur', $texte);
    }
}
