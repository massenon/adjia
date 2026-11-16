<?php

namespace Tests\Feature\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Exceptions\Compta\EcritureImmuableException;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Ligne;
use App\Models\Compta\Periode;
use App\Services\Compta\ExerciceService;
use App\Services\Compta\JournalEntryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EcritureTest extends ComptaTestCase
{
    private function service(): JournalEntryService
    {
        return app(JournalEntryService::class);
    }

    public function test_une_ecriture_equilibree_est_validee_et_numerotee()
    {
        $e = $this->valide(25000);

        $this->assertSame(Ecriture::VALIDEE, $e->statut);
        $this->assertMatchesRegularExpression('/^OD-' . today()->format('Y') . '-0001$/', $e->numero);
        $this->assertSame(25000, $e->total_debit);
        $this->assertSame(25000, $e->total_credit);
    }

    public function test_une_ecriture_desequilibree_est_refusee_par_le_service()
    {
        $this->exercice();
        $e = $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'Faux'], [
            ['compte' => '6288', 'debit' => 10000], ['compte' => '5711', 'credit' => 9000],
        ], null);

        $this->expectException(ComptaException::class);
        $this->expectExceptionMessage('déséquilibrée');
        $this->service()->valider($e, null);
    }

    public function test_la_contrainte_applicative_du_modele_refuse_aussi_un_contournement_du_service()
    {
        $this->exercice();
        $e = $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'Faux'], [
            ['compte' => '6288', 'debit' => 10000], ['compte' => '5711', 'credit' => 9000],
        ], null);

        $this->expectException(ComptaException::class);
        $e->forceFill(['statut' => Ecriture::VALIDEE, 'numero' => 'OD-X', 'exercice_id' => $this->exercice()->id, 'periode_id' => Periode::first()->id])->save();
    }

    public function test_la_base_refuse_une_ligne_avec_debit_et_credit()
    {
        $e = $this->brouillon();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('compta_lignes')->insert(['ecriture_id' => $e->id, 'debit' => 5, 'credit' => 5, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_une_ligne_a_la_fois_debit_et_credit_ou_negative_est_refusee()
    {
        foreach ([['debit' => 5, 'credit' => 5], ['debit' => -5, 'credit' => 0]] as $montants) {
            try {
                $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'X'], [['compte' => '6288'] + $montants], null);
                $this->fail('Ligne invalide acceptée.');
            } catch (ComptaException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_la_numerotation_est_sans_trou_meme_apres_un_echec()
    {
        $this->exercice();
        $a = $this->service()->valider($this->brouillon(), null);

        // Une validation qui échoue (compte désactivé) ne consomme aucun numéro.
        $mauvaise = $this->brouillon();
        \App\Models\Compta\Compte::where('code', '6288')->update(['actif' => false]);
        try {
            $this->service()->valider($mauvaise, null);
            $this->fail('Compte désactivé accepté.');
        } catch (ComptaException) {
        }
        \App\Models\Compta\Compte::where('code', '6288')->update(['actif' => true]);
        $c = $this->service()->valider($this->brouillon(), null);

        $this->assertSame([1, 2], [$a->sequence, $c->sequence]);
        $this->assertSame(['OD-' . today()->format('Y') . '-0001', 'OD-' . today()->format('Y') . '-0002'], [$a->numero, $c->numero]);
    }

    public function test_une_ecriture_validee_est_immuable()
    {
        $e = $this->valide();

        foreach ([
            fn () => $e->fresh()->update(['libelle' => 'Modifié']),
            fn () => $e->fresh()->delete(),
            fn () => $e->lignes()->first()->update(['debit' => 1]),
            fn () => $e->lignes()->first()->delete(),
            fn () => Ligne::create(['ecriture_id' => $e->id, 'compte_id' => $e->lignes()->first()->compte_id, 'debit' => 1]),
        ] as $tentative) {
            try {
                $tentative();
                $this->fail('Une écriture validée a été modifiée.');
            } catch (EcritureImmuableException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('Frais divers', $e->fresh()->libelle);
        $this->assertSame(2, $e->lignes()->count());
    }

    public function test_extourne_cree_l_ecriture_inverse_et_ne_se_fait_qu_une_fois()
    {
        $e = $this->valide(40000);
        $x = $this->service()->extourner($e, null, null, 'erreur de saisie');

        $this->assertSame(Ecriture::VALIDEE, $x->statut);
        $this->assertSame($e->id, $x->extourne_de_id);
        $this->assertSame(0, $this->solde('6288'));
        $this->assertSame(0, $this->solde('5711'));

        $this->expectException(ComptaException::class);
        $this->service()->extourner($e->fresh(), null, null);
    }

    public function test_une_periode_verrouillee_refuse_l_ecriture()
    {
        $this->exercice();
        $periode = Periode::whereDate('date_debut', '<=', today())->whereDate('date_fin', '>=', today())->firstOrFail();
        app(ExerciceService::class)->verrouiller($periode, null);

        try {
            $this->service()->valider($this->brouillon(), null);
            $this->fail('Une période verrouillée a accepté une écriture.');
        } catch (ComptaException $e) {
            $this->assertStringContainsString('verrouillée', $e->getMessage());
        }

        app(ExerciceService::class)->deverrouiller($periode, null);
        $this->assertSame(Ecriture::VALIDEE, $this->service()->valider($this->brouillon(), null)->statut);
    }

    public function test_un_exercice_cloture_ou_absent_refuse_l_ecriture()
    {
        $this->exercice();
        $brouillon = $this->brouillon(10000, (today()->year + 1) . '-02-10');

        $this->expectException(ComptaException::class);
        $this->expectExceptionMessage('Aucun exercice ouvert');
        $this->service()->valider($brouillon, null);
    }

    public function test_un_seul_exercice_ouvert_a_la_fois()
    {
        $this->exercice();
        $this->expectException(ComptaException::class);
        $this->expectExceptionMessage('encore ouvert');
        app(ExerciceService::class)->ouvrir(Carbon::create(today()->year + 1, 1, 1), Carbon::create(today()->year + 1, 12, 31), null, null);
    }

    public function test_la_base_garantit_aussi_un_seul_exercice_ouvert()
    {
        $this->exercice();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('compta_exercices')->insert(['libelle' => 'Autre', 'date_debut' => '2030-01-01', 'date_fin' => '2030-12-31', 'statut' => 'ouvert', 'cle_ouvert' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_un_compte_de_regroupement_ou_un_tiers_manquant_refuse_la_validation()
    {
        $this->exercice();
        $regroupement = $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'X'], [['compte' => '62', 'debit' => 5], ['compte' => '5711', 'credit' => 5]], null);
        $sansTiers = $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'Y'], [['compte' => '4111', 'debit' => 5], ['compte' => '5711', 'credit' => 5]], null);

        foreach ([$regroupement, $sansTiers] as $e) {
            try {
                $this->service()->valider($e, null);
                $this->fail('Écriture invalide validée.');
            } catch (ComptaException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_validation_en_masse_valide_les_bonnes_et_signale_les_autres()
    {
        $this->exercice();
        $ok = $this->brouillon();
        $ko = $this->service()->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'KO'], [['compte' => '6288', 'debit' => 5], ['compte' => '5711', 'credit' => 4]], null);

        $r = $this->service()->validerEnMasse([$ok->id, $ko->id], null);

        $this->assertSame(1, $r['validees']);
        $this->assertArrayHasKey($ko->id, $r['echecs']);
        $this->assertSame(Ecriture::BROUILLON, $ko->fresh()->statut);
    }
}
