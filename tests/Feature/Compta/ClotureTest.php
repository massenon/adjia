<?php

namespace Tests\Feature\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Periode;
use App\Services\Compta\ClotureService;
use App\Services\Compta\DepenseService;
use App\Services\Compta\JournalEntryService;
use App\Services\Compta\ReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ClotureTest extends ComptaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cloture(): ClotureService
    {
        return app(ClotureService::class);
    }

    private function depense(int $montant)
    {
        return app(DepenseService::class)->enregistrer(['date_depense' => '2026-10-10', 'libelle' => 'Loyer', 'compte_id' => Compte::where('code', '6226')->value('id'), 'montant_ttc' => $montant, 'tva_taux' => '0', 'mode' => 'especes'], null, null);
    }

    public function test_la_cloture_est_refusee_tant_qu_un_brouillon_existe()
    {
        $exercice = $this->exercice(2026);
        $this->brouillon();

        $this->assertFalse($this->cloture()->peutCloturer($exercice));
        $this->expectException(ComptaException::class);
        $this->expectExceptionMessage('brouillon');
        $this->cloture()->cloturer($exercice, null);
    }

    public function test_la_cloture_genere_le_resultat_131_verrouille_et_ferme_l_exercice()
    {
        $this->factureComptable(); // 100 000 de ventes
        $this->depense(40000);
        $exercice = Exercice::firstOrFail();

        $this->cloture()->cloturer($exercice, null);

        $exercice->refresh();
        $this->assertSame(Exercice::CLOTURE, $exercice->statut);
        $this->assertNull($exercice->cle_ouvert);
        $this->assertSame(60000, $exercice->resultat);
        $ecriture = Ecriture::where('nature', Ecriture::CLOTURE)->firstOrFail();
        $this->assertSame(Ecriture::VALIDEE, $ecriture->statut);
        $this->assertSame(60000, (int) $ecriture->lignes()->whereHas('compte', fn ($q) => $q->where('code', '131'))->value('credit'));
        $this->assertSame(0, $this->solde('706'));
        $this->assertSame(0, $this->solde('6226'));
        $this->assertSame(0, Periode::where('exercice_id', $exercice->id)->where('verrouillee', false)->count());

        // L'exercice clôturé n'accepte plus d'écriture, et le compte de résultat l'affiche toujours (hors écriture de clôture).
        $this->expectException(ComptaException::class);
        try {
            app(JournalEntryService::class)->valider($this->brouillon(5, '2026-11-01'), null);
        } finally {
            $this->assertSame(60000, app(ReportService::class)->generer('resultat', ['exercice_id' => $exercice->id])['resume'][0][1]);
        }
    }

    public function test_une_perte_est_portee_au_compte_139()
    {
        $this->exercice(2026);
        $this->depense(25000);

        $this->cloture()->cloturer(Exercice::firstOrFail(), null);

        $this->assertSame(-25000, Exercice::first()->resultat);
        $this->assertSame(25000, (int) DB::table('compta_lignes AS l')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')->where('c.code', '139')->sum('l.debit'));
    }

    public function test_ouvrir_l_exercice_suivant_reporte_les_soldes_de_bilan_avec_leurs_tiers()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 18000, 'especes');
        $this->depense(40000);
        $ancien = Exercice::firstOrFail();
        $this->cloture()->cloturer($ancien, null);

        $nouveau = $this->cloture()->ouvrir(Carbon::create(2027, 1, 1), Carbon::create(2027, 12, 31), null, null);

        $this->assertTrue($nouveau->fresh()->a_nouveaux_generes);
        $an = Ecriture::where('nature', Ecriture::A_NOUVEAU)->firstOrFail();
        $this->assertSame('AN', $an->journal->code);
        $this->assertSame($nouveau->id, $an->exercice_id);
        $this->assertSame('2027-01-01', $an->date_ecriture->toDateString());

        $balance = collect(app(ReportService::class)->generer('balance', ['exercice_id' => $nouveau->id])['lignes'])->keyBy('code');
        $this->assertSame(100000, $balance['4111']['solde_debit']); // 118 000 facturés − 18 000 réglés
        $this->assertSame(60000, $balance['131']['solde_credit']);  // résultat de l'exercice précédent, avant affectation
        $this->assertSame(1, $an->lignes()->where('tiers_type', 'client')->where('tiers_id', $facture->client_id)->count());
        $this->assertArrayNotHasKey('706', $balance->all(), 'Les comptes de gestion repartent à zéro.');

        // Les à-nouveaux ne sont pas dupliqués dans le lettrage ni la balance âgée.
        $agee = app(ReportService::class)->generer('agee-clients', ['exercice_id' => $nouveau->id, 'au' => '2027-01-31']);
        $this->assertSame(100000, $agee['totaux']['total']);
    }

    public function test_les_a_nouveaux_sont_idempotents_et_exigent_un_exercice_precedent_cloture()
    {
        $this->factureComptable();
        $ancien = Exercice::firstOrFail();

        try {
            $this->cloture()->genererANouveaux($ancien, $ancien, null);
            $this->fail('À-nouveaux depuis un exercice ouvert.');
        } catch (ComptaException $e) {
            $this->assertStringContainsString('Clôturez', $e->getMessage());
        }

        $this->cloture()->cloturer($ancien, null);
        $nouveau = $this->cloture()->ouvrir(Carbon::create(2027, 1, 1), Carbon::create(2027, 12, 31), null, null);
        $this->cloture()->genererANouveaux($nouveau, $ancien->fresh(), null);
        $this->assertSame(1, Ecriture::where('nature', Ecriture::A_NOUVEAU)->count());
    }

    public function test_les_controles_signalent_l_ecart_de_valorisation_des_stocks()
    {
        $exercice = $this->exercice(2026);
        $this->articleEnStock('10', 1000);

        $messages = collect($this->cloture()->controles($exercice))->where('niveau', 'avertissement')->pluck('message')->implode(' ');

        $this->assertStringContainsString('Stocks', $messages);
    }

    public function test_une_periode_d_un_exercice_cloture_ne_se_deverrouille_pas()
    {
        $this->factureComptable();
        $this->cloture()->cloturer(Exercice::firstOrFail(), null);

        $this->expectException(ComptaException::class);
        app(\App\Services\Compta\ExerciceService::class)->deverrouiller(Periode::with('exercice')->first(), null);
    }
}
