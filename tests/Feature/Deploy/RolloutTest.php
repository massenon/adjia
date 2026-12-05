<?php

namespace Tests\Feature\Deploy;

use Database\Seeders\CaissePermissionsSeeder;
use Database\Seeders\ComptaDefaultsSeeder;
use Database\Seeders\ComptaPlanComptableSeeder;
use Database\Seeders\ProductionRolloutSeeder;
use Database\Seeders\StockDefaultsSeeder;
use Illuminate\Support\Facades\DB;

class RolloutTest extends DeployTestCase
{
    /** Empreinte du contenu de toutes les tables (hors migrations et horodatages) : change dès qu'une ligne est créée ou modifiée. */
    private function empreinte(): array
    {
        $empreinte = [];
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $ligne) {
            $table = array_values((array) $ligne)[0];
            if ($table === 'migrations') {
                continue;
            }
            $colonnes = array_values(array_diff(
                array_column(DB::select("SHOW COLUMNS FROM `{$table}`"), 'Field'),
                ['created_at', 'updated_at']
            ));
            $lignes = DB::table($table)->get($colonnes)->map(function ($l) {
                return json_encode($l);
            })->sort()->values()->all();
            $empreinte[$table] = [count($lignes), md5(implode("\n", $lignes))];
        }

        return $empreinte;
    }

    private function rollout(bool $contenu = true): void
    {
        (new ProductionRolloutSeeder())->forcerContenu($contenu)->__invoke();
    }

    public function test_le_rollout_deux_fois_de_suite_ne_change_rien_et_ne_cree_aucun_doublon()
    {
        $this->rollout();
        $apres1 = $this->empreinte();
        $this->rollout();
        $apres2 = $this->empreinte();

        $this->assertSame($apres1, $apres2);
        $this->assertGreaterThan(0, $apres1['permissions'][0]);
        $this->assertGreaterThan(0, $apres1['products'][0]);

        foreach ([
            ['permissions', ['name', 'guard_name']], ['stock_unites', ['code']], ['stock_emplacements', ['code']],
            ['caisse_points_vente', ['code']], ['compta_comptes', ['code']], ['compta_journaux', ['code']],
            ['payment_platforms', ['slug']], ['chat_kb_articles', ['cle']], ['formations', ['slug']], ['realisations', ['slug']],
            ['products', ['en_Product_Slug']], ['categories', ['en_Category_Slug']], ['brands', ['en_BrandSlug']],
            ['settings', ['slug']], ['currencies', ['currency']], ['seo_settings', ['slug']], ['faqs', ['question_fr']],
        ] as [$table, $colonnes]) {
            $doublons = DB::table($table)->select($colonnes)->groupBy($colonnes)->havingRaw('count(*) > 1')->count();
            $this->assertSame(0, $doublons, "Doublons dans {$table}");
        }
        $this->assertSame(1, DB::table('menus')->where('en_name', 'Realisations')->count());
    }

    public function test_le_rollout_pose_les_donnees_de_reference_attendues()
    {
        $this->rollout();

        $this->assertSame(12, DB::table('categories')->where('Status', 1)->count());
        $this->assertSame('XOF', DB::table('settings')->where('slug', 'default_currency')->value('value'));
        $this->assertSame(['atelier', 'boutique'], DB::table('caisse_points_vente')->orderBy('code')->pluck('code')->all());
        $this->assertTrue(DB::table('compta_comptes')->count() > 100);
        $this->assertTrue(DB::table('permissions')->where('name', 'chat-list')->exists());
        // 73 produits hérités + 10 actifs + 21 nouveaux (les 19 doublons n'existent que dans la base importée de production)
        $this->assertSame(104, DB::table('products')->count());
        $this->assertSame(104, DB::table('products')->where('Status', 1)->count());
    }

    public function test_le_contenu_n_est_applique_qu_une_fois_sauf_demande()
    {
        DB::table('settings')->where('slug', ProductionRolloutSeeder::MEMOIRE)->delete();
        $this->assertNull(ProductionRolloutSeeder::contenuAppliqueLe());
        $this->assertCount(16, array_filter((new ProductionRolloutSeeder())->plan(), function ($e) {
            return $e['prevue'];
        }));

        $this->rollout(false);
        $this->assertNotNull(ProductionRolloutSeeder::contenuAppliqueLe());

        // Une retouche faite ensuite dans l'administration (prix, réglage) survit à un nouveau rollout.
        $id = DB::table('products')->where('Status', 1)->value('id');
        DB::table('products')->where('id', $id)->update(['Price' => 77777]);
        DB::table('settings')->where('slug', 'call_us')->update(['value' => '+229 00 00 00 00']);
        $this->rollout(false);
        $this->assertEquals(77777, DB::table('products')->where('id', $id)->value('Price'));
        $this->assertSame('+229 00 00 00 00', DB::table('settings')->where('slug', 'call_us')->value('value'));
        $this->assertCount(12, array_filter((new ProductionRolloutSeeder())->plan(), function ($e) {
            return $e['prevue'];
        }));

        // Le contenu rejoué sur demande remet bien les valeurs de référence.
        $this->rollout(true);
        $this->assertNotSame('+229 00 00 00 00', DB::table('settings')->where('slug', 'call_us')->value('value'));
    }

    public function test_l_ordre_respecte_les_dependances()
    {
        $classes = array_column(ProductionRolloutSeeder::etapes(), 0);
        $position = function (string $classe) use ($classes) {
            return array_search($classe, $classes, true);
        };

        $this->assertLessThan($position(CaissePermissionsSeeder::class), $position(StockDefaultsSeeder::class));
        $this->assertLessThan($position(ComptaDefaultsSeeder::class), $position(ComptaPlanComptableSeeder::class));
        foreach (ProductionRolloutSeeder::etapes() as [$classe, $famille]) {
            $this->assertTrue(class_exists($classe), $classe);
            $this->assertContains($famille, [ProductionRolloutSeeder::REFERENCE, ProductionRolloutSeeder::CONTENU]);
        }
    }

    public function test_les_seeders_de_demonstration_sont_exclus_du_rollout()
    {
        $classes = array_column(ProductionRolloutSeeder::etapes(), 0);
        foreach (array_keys(ProductionRolloutSeeder::interdits()) as $interdit) {
            $this->assertTrue(class_exists($interdit), $interdit);
            $this->assertNotContains($interdit, $classes);
        }
        foreach (['StockDemoSeeder', 'CrmDemoSeeder', 'RemoveDemoSocialProofSeeder', 'DatabaseSeeder', 'UserTableSeeder', 'AdminTableSeeder'] as $nom) {
            $this->assertArrayHasKey('Database\\Seeders\\' . $nom, ProductionRolloutSeeder::interdits());
        }
    }

    public function test_les_seeders_de_demo_refusent_de_tourner_en_production()
    {
        $this->app['env'] = 'production';
        $avant = DB::table('stock_articles')->count() + DB::table('crm_clients')->count() + DB::table('testimonials')->count();
        try {
            (new \Database\Seeders\CrmDemoSeeder())->run();
            (new \Database\Seeders\RemoveDemoSocialProofSeeder())->run();
            (new \Database\Seeders\StockDemoSeeder())->run();
        } catch (\RuntimeException $e) {
            // StockDemoSeeder refuse en levant une exception : c'est le comportement attendu.
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertSame($avant, DB::table('stock_articles')->count() + DB::table('crm_clients')->count() + DB::table('testimonials')->count());
    }
}
