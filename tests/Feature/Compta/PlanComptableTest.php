<?php

namespace Tests\Feature\Compta;

use App\Models\Compta\Compte;
use App\Services\Compta\ChartOfAccountsImporter;
use Database\Seeders\ComptaPlanComptableSeeder;
use Illuminate\Support\Facades\DB;

class PlanComptableTest extends ComptaTestCase
{
    public function test_le_plan_importe_couvre_les_neuf_classes_et_toutes_les_lignes_du_fichier()
    {
        $lignes = array_filter(file(base_path(ChartOfAccountsImporter::FICHIER), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $this->assertSame(count($lignes) - 1, Compte::count(), 'Tous les comptes du fichier (hors en-tête) doivent être importés.');
        $this->assertSame(range(1, 9), Compte::distinct()->orderBy('classe')->pluck('classe')->all());
        $this->assertSame(9, Compte::where('niveau', 1)->count());
    }

    public function test_l_import_est_idempotent_et_sans_doublon()
    {
        $avant = Compte::count();
        $this->seed(ComptaPlanComptableSeeder::class);
        $this->seed(ComptaPlanComptableSeeder::class);

        $this->assertSame($avant, Compte::count());
        $this->assertSame(0, DB::table('compta_comptes')->select('code')->groupBy('code')->havingRaw('COUNT(*) > 1')->count());
    }

    public function test_classe_parent_niveau_et_type_sont_deduits_du_code()
    {
        $c4111 = Compte::where('code', '4111')->firstOrFail();
        $this->assertSame(4, $c4111->classe);
        $this->assertSame('411', $c4111->parent->code);
        $this->assertSame('41', $c4111->parent->parent->code);
        $this->assertSame(Compte::CLIENT, $c4111->type);
        $this->assertTrue($c4111->lettrable);
        $this->assertSame(Compte::FOURNISSEUR, Compte::where('code', '4011')->value('type'));
        $this->assertSame(Compte::GENERAL, Compte::where('code', '5711')->value('type'));
        $this->assertFalse((bool) Compte::where('code', '41')->value('imputable'), 'Un compte à deux chiffres est un regroupement.');
        $this->assertSame($c4111->niveau, Compte::where('code', '411')->value('niveau') + 1);
    }

    public function test_les_libelles_ne_sont_jamais_tronques()
    {
        $long = Compte::where('code', '603')->value('libelle');
        $this->assertGreaterThan(200, mb_strlen($long));
        $this->assertStringContainsString('Actions démembrées', Compte::where('code', '5024')->value('libelle'), 'Le libellé entre guillemets contenant un « ; » est conservé.');
    }

    public function test_un_compte_utilisateur_et_l_activation_survivent_a_un_nouvel_import()
    {
        Compte::where('code', '4111')->update(['actif' => false]);
        Compte::create(['code' => '41119', 'libelle' => 'Clients spéciaux', 'classe' => 4, 'niveau' => 6, 'type' => 'client', 'lettrable' => true, 'source' => 'utilisateur']);

        $this->seed(ComptaPlanComptableSeeder::class);

        $this->assertFalse(Compte::where('code', '4111')->value('actif'));
        $this->assertSame('Clients spéciaux', Compte::where('code', '41119')->value('libelle'));
    }

    public function test_comptes_requis_par_la_correspondance_par_defaut_existent_dans_le_plan()
    {
        foreach (\App\Services\Compta\AccountMapping::DEFINITION as $cles) {
            foreach ($cles as $cle => [, $code]) {
                if ($code !== '') {
                    $this->assertTrue(Compte::where('code', $code)->exists(), "Le compte par défaut $code ($cle) est absent du plan.");
                }
            }
        }
    }
}
