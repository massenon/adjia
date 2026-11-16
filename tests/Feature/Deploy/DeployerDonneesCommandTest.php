<?php

namespace Tests\Feature\Deploy;

use Database\Seeders\ProductionRolloutSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DeployerDonneesCommandTest extends DeployTestCase
{
    private function nombreDeLignes(): int
    {
        return DB::table('permissions')->count() + DB::table('products')->count() + DB::table('settings')->count() + DB::table('stock_unites')->count();
    }

    public function test_la_simulation_liste_les_etapes_sans_rien_ecrire()
    {
        $avant = $this->nombreDeLignes();

        $code = Artisan::call('adjia:deployer-donnees', ['--dry-run' => true]);
        $sortie = Artisan::output();

        $this->assertSame(0, $code);
        $this->assertSame($avant, $this->nombreDeLignes());
        $this->assertStringContainsString('Simulation', $sortie);
        foreach (ProductionRolloutSeeder::etapes() as [, , $titre]) {
            $this->assertStringContainsString($titre, $sortie);
        }
        foreach (['StockDemoSeeder', 'CrmDemoSeeder', 'RemoveDemoSocialProofSeeder'] as $interdit) {
            $this->assertStringContainsString($interdit, $sortie);
        }
    }

    public function test_sans_confirmation_de_sauvegarde_rien_n_est_execute()
    {
        $avant = $this->nombreDeLignes();

        $this->artisan('adjia:deployer-donnees')
            ->expectsConfirmation('Avez-vous fait une sauvegarde complète de la base juste avant (mysqldump) ?', 'no')
            ->assertExitCode(1);

        $this->assertSame($avant, $this->nombreDeLignes());
    }

    public function test_avec_la_sauvegarde_confirmee_les_donnees_sont_installees_une_seule_fois()
    {
        DB::table('settings')->where('slug', ProductionRolloutSeeder::MEMOIRE)->delete();

        $this->assertSame(0, Artisan::call('adjia:deployer-donnees', ['--sauvegarde-faite' => true]));
        $this->assertGreaterThan(0, DB::table('products')->count());
        $this->assertNotNull(ProductionRolloutSeeder::contenuAppliqueLe());

        // Deuxième exécution : le contenu est ignoré (les retouches de l'administration survivent).
        DB::table('settings')->where('slug', 'call_us')->update(['value' => '+229 00 00 00 00']);
        $this->assertSame(0, Artisan::call('adjia:deployer-donnees', ['--sauvegarde-faite' => true]));
        $this->assertStringContainsString('ignoré', Artisan::output());
        $this->assertSame('+229 00 00 00 00', DB::table('settings')->where('slug', 'call_us')->value('value'));
    }
}
