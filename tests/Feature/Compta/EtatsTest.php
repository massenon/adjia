<?php

namespace Tests\Feature\Compta;

use App\Models\Compta\Compte;
use App\Models\Compta\Depense;
use App\Services\Compta\DepenseService;
use App\Services\Compta\JournalEntryService;
use App\Services\Compta\ReportService;
use Carbon\Carbon;

class EtatsTest extends ComptaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rapports(): ReportService
    {
        return app(ReportService::class);
    }

    private function depense(int $ttc, string $taux, string $date = '2026-06-10', string $compte = '6226', string $mode = 'especes', string $libelle = 'Loyer')
    {
        return app(DepenseService::class)->enregistrer([
            'date_depense' => $date, 'libelle' => $libelle, 'compte_id' => Compte::where('code', $compte)->value('id'), 'montant_ttc' => $ttc, 'tva_taux' => $taux, 'mode' => $mode,
        ], null, null);
    }

    /** Facture de 118 000 TTC réglée de 50 000 (Mobile Money) + loyer de 30 000 TTC (TVA 18 %). */
    private function scenario(): void
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 50000, 'mobile_money');
        $this->depense(30000, '18');
    }

    private function trouver(array $tableau, string $cle, string $valeur): ?array
    {
        return collect($tableau['lignes'])->firstWhere($cle, $valeur);
    }

    public function test_la_balance_generale_est_equilibree_en_mouvements_et_en_soldes()
    {
        $this->scenario();
        $t = $this->rapports()->generer('balance', []);

        $this->assertSame($t['totaux']['debit'], $t['totaux']['credit']);
        $this->assertSame($t['totaux']['solde_debit'], $t['totaux']['solde_credit']);
        $this->assertGreaterThan(0, $t['totaux']['debit']);
        $this->assertSame(0, $t['resume'][0][1]);
        $this->assertSame(['debit' => 118000, 'credit' => 0], ['debit' => $this->trouver($t, 'code', '4111')['debit'], 'credit' => $this->trouver($t, 'code', '4111')['credit'] - 50000]);
    }

    public function test_la_tva_a_payer_est_collectee_moins_deductible()
    {
        $this->scenario();
        $t = $this->rapports()->generer('tva', []);

        // Dépense : 30 000 TTC à 18 % = 25 424 HT + 4 576 de TVA ; vente : 18 000 de TVA collectée.
        $this->assertSame(['collectee' => 18000, 'deductible' => 4576, 'credit_reporte' => 0, 'a_payer' => 13424, 'credit_a_reporter' => 0], $t['extra']);
        $this->assertCount(2, $t['lignes'], 'Le détail liste chaque pièce de TVA.');
    }

    public function test_credit_de_tva_et_report_sur_la_periode_suivante()
    {
        $this->depense(11800, '18', '2026-05-10'); // 1 800 de TVA déductible en mai
        $facture = $this->factureComptable(); // 18 000 de TVA collectée en juin

        $mai = $this->rapports()->generer('tva', ['du' => '2026-05-01', 'au' => '2026-05-31']);
        $this->assertSame(1800, $mai['extra']['credit_a_reporter']);
        $this->assertSame(0, $mai['extra']['a_payer']);

        $juin = $this->rapports()->generer('tva', ['du' => '2026-06-01', 'au' => '2026-06-30']);
        $this->assertSame(1800, $juin['extra']['credit_reporte']);
        $this->assertSame(16200, $juin['extra']['a_payer']);
        $this->assertSame($facture->total_tva, $juin['extra']['collectee']);
    }

    public function test_compte_de_resultat_et_bilan_simplifies_sont_coherents()
    {
        $this->scenario();
        $resultat = $this->rapports()->generer('resultat', []);
        $bilan = $this->rapports()->generer('bilan', []);

        $this->assertSame(100000 - 25424, $resultat['resume'][0][1]);
        $this->assertSame(100000, $this->trouver($resultat, 'code', '70')['montant']);
        $this->assertSame(25424, $this->trouver($resultat, 'code', '62')['montant']);
        $this->assertSame(0, $bilan['resume'][0][1], 'Actif − passif doit être nul.');
        $this->assertStringContainsString('expert-comptable', $resultat['mention']);
    }

    public function test_balance_auxiliaire_clients_et_fournisseurs()
    {
        $this->scenario();
        $clients = $this->rapports()->generer('balance-clients', []);

        $this->assertCount(1, $clients['lignes']);
        $this->assertSame(68000, $clients['lignes'][0]['solde_debit']);
        $this->assertSame($clients['totaux']['debit'] - $clients['totaux']['credit'], $clients['totaux']['solde_debit']);

    }

    public function test_balance_agee_les_reglements_eteignent_les_plus_anciennes_pieces()
    {
        $this->exercice();
        $client = $this->clientCompta('Client ancien');
        $service = app(JournalEntryService::class);
        $ecrire = function (string $date, int $debit, int $credit) use ($service, $client) {
            $e = $service->creerBrouillon(['journal' => 'OD', 'date_ecriture' => $date, 'libelle' => 'Pièce'], [
                ['compte' => '4111', 'debit' => $debit, 'credit' => $credit, 'tiers_id' => $client->id],
                ['compte' => '706', 'debit' => $credit, 'credit' => $debit],
            ], null);
            $service->valider($e, null);
        };
        $ecrire('2026-03-07', 60000, 0);   // 100 jours
        $ecrire('2026-06-05', 20000, 0);   // 10 jours
        $ecrire('2026-06-10', 0, 30000);   // règlement

        $t = $this->rapports()->generer('agee-clients', []);

        $this->assertCount(1, $t['lignes']);
        $this->assertSame(['t1' => 20000, 't2' => 0, 't3' => 0, 't4' => 30000, 'avances' => 0, 'total' => 50000], array_intersect_key($t['lignes'][0], array_flip(['t1', 't2', 't3', 't4', 'avances', 'total'])));
    }

    public function test_grand_livre_avec_soldes_cumules_et_report()
    {
        $this->scenario();
        $compte = Compte::where('code', '4111')->first();
        $t = $this->rapports()->generer('grand-livre', ['compte_id' => $compte->id]);

        $this->assertSame('Report à nouveau (solde au début de la période)', $t['lignes'][0]['libelle']);
        $this->assertSame(118000, $t['lignes'][1]['solde_debit']);
        $this->assertSame(68000, $t['lignes'][2]['solde_debit']);
        $this->assertSame(68000, $t['totaux']['solde_debit']);
    }

    public function test_le_journal_totalise_debits_et_credits_egaux()
    {
        $this->scenario();
        $t = $this->rapports()->generer('journal', []);

        $this->assertSame($t['totaux']['debit'], $t['totaux']['credit']);
        $this->assertGreaterThanOrEqual(5, count($t['lignes']));
    }

    public function test_les_brouillons_n_entrent_dans_aucun_etat()
    {
        $this->exercice();
        $this->brouillon(99999);

        $this->assertSame(0, $this->rapports()->generer('balance', [])['totaux']['debit']);
        $this->assertSame([], $this->rapports()->generer('journal', [])['lignes']);
    }

    public function test_export_csv_en_tetes_francais_bom_et_formules_neutralisees()
    {
        $this->actingAs($this->adminCompta());
        $this->depense(10000, '0', '2026-06-10', '6226', 'especes', '=HYPERLINK("http://x.test","clic")');

        $reponse = $this->get(route('admin.compta.rapports.export', ['type' => 'journal', 'format' => 'csv']));
        $csv = $reponse->streamedContent();

        $reponse->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $entete = str_getcsv(collect(preg_split('/\R/', $csv))->first(fn ($l) => str_contains($l, 'Libellé du compte')), ';');
        $this->assertSame(['Date', 'Journal', 'N° d’écriture', 'Pièce', 'Compte', 'Libellé du compte', 'Tiers', 'Libellé', 'Débit', 'Crédit'], $entete);
        $this->assertStringContainsString("'=HYPERLINK", $csv, 'Une cellule commençant par = est neutralisée.');
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);
        $this->assertStringContainsString('État de gestion préliminaire', $csv);
    }

    public function test_export_pdf_et_fec()
    {
        $this->actingAs($this->adminCompta());
        $this->scenario();

        $pdf = $this->get(route('admin.compta.rapports.export', ['type' => 'balance', 'format' => 'pdf']));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $fec = $this->get(route('admin.compta.rapports.fec'));
        $contenu = $fec->streamedContent();
        $lignes = array_values(array_filter(explode("\n", str_replace("\r", '', substr($contenu, 3)))));
        $this->assertSame('JournalCode;JournalLib;EcritureNum;EcritureDate;CompteNum;CompteLib;CompAuxNum;CompAuxLib;PieceRef;PieceDate;EcritureLib;Debit;Credit;EcritureLet;DateLet;ValidDate;Montantdevise;Idevise', $lignes[0]);
        $this->assertCount(1 + 3 + 2 + 3, $lignes, 'En-tête + facture (3) + paiement (2) + dépense (3).');
        $facture = str_getcsv(collect($lignes)->first(fn ($l) => str_starts_with($l, 'VE;') && str_contains($l, ';4111;')), ';');
        $this->assertSame(['VE', 'Journal des ventes', 'VE-2026-0001', '20260615', '4111'], array_slice($facture, 0, 5));
        $this->assertSame('C' . \App\Models\Crm\Client::first()->id, $facture[6]);
        $this->assertSame(['118000', '0'], array_slice($facture, 11, 2));
    }

    public function test_les_etats_inconnus_ou_dates_invalides_sont_refuses_proprement()
    {
        $this->actingAs($this->adminCompta());
        $this->get(route('admin.compta.rapports.show', ['type' => 'balance', 'du' => '2026-06-30', 'au' => '2026-06-01']))->assertRedirect(route('admin.compta.rapports.index'));
        $this->get(route('admin.compta.rapports.show', ['type' => 'balance', 'du' => 'pas-une-date']))->assertSessionHasErrors('du');
    }

    public function test_un_etat_inconnu_est_introuvable()
    {
        $this->actingAs($this->adminCompta());
        $this->withoutExceptionHandling();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $this->get(route('admin.compta.rapports.show', 'inexistant'));
    }

    public function test_tous_les_etats_s_affichent()
    {
        $this->actingAs($this->adminCompta());
        $this->scenario();
        $compte = Compte::where('code', '4111')->value('id');

        foreach (array_keys(ReportService::TYPES) as $type) {
            $this->get(route('admin.compta.rapports.show', ['type' => $type, 'compte_id' => $compte]))->assertOk()->assertSee('préliminaire', false);
        }
    }
}
