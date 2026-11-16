<?php

namespace Tests\Feature\Compta;

use App\Models\Caisse\Mouvement as MouvementCaisse;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Models\Stock\BonCommande;
use App\Services\Caisse\CashSessionService;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Facturation\PaymentService;
use App\Services\Stock\PurchaseOrderService;
use Illuminate\Support\Facades\DB;

class ComptabilisationTest extends ComptaTestCase
{
    /** @return array<string, array{0: int, 1: int}> code => [débit, crédit] des lignes d'une écriture */
    private function lignes(Ecriture $e): array
    {
        $r = [];
        foreach ($e->lignes()->with('compte')->get() as $l) {
            $r[$l->compte->code] = [$l->debit, $l->credit];
        }

        return $r;
    }

    private function ecritureDe(string $type, int $id, string $evenement): ?Ecriture
    {
        return Ecriture::where('source_type', $type)->where('source_id', $id)->where('source_event', $evenement)->first();
    }

    public function test_facture_avec_tva_debit_client_ttc_credit_ventes_ht_et_tva()
    {
        $facture = $this->factureComptable();
        $e = $this->ecritureDe('fact_document', $facture->id, 'emission');

        $this->assertSame(Ecriture::VALIDEE, $e->statut);
        $this->assertSame($facture->numero, $e->piece);
        $this->assertSame('VE', $e->journal->code);
        $this->assertSame(['4111' => [118000, 0], '706' => [0, 100000], '4431' => [0, 18000]], $this->lignes($e));
        $ligneClient = $e->lignes()->first();
        $this->assertSame('client:' . $facture->client_id, $ligneClient->tiers_cle);
    }

    public function test_facture_sans_tva_regime_non_assujetti_n_a_pas_de_ligne_de_tva()
    {
        app(\App\Services\Facturation\Parametres::class)->enregistrer(['tva_active' => '0']);
        $facture = $this->factureComptable([$this->ligneFacture(['tva_taux' => '0'])], ['tva_active' => false]);

        $e = $this->ecritureDe('fact_document', $facture->id, 'emission');
        $this->assertSame(0, $facture->total_tva);
        $this->assertSame(['4111' => [100000, 0], '706' => [0, 100000]], $this->lignes($e));
        $this->assertSame(0, $this->solde('4431'));
    }

    public function test_le_taux_de_tva_vient_des_documents_et_non_du_code()
    {
        $facture = $this->factureComptable([$this->ligneFacture(['tva_taux' => '10'])]);
        $this->assertSame(['4111' => [110000, 0], '706' => [0, 100000], '4431' => [0, 10000]], $this->lignes($this->ecritureDe('fact_document', $facture->id, 'emission')));
    }

    public function test_le_compte_de_vente_depend_du_type_de_produit()
    {
        $produit = $this->produit(50000);
        $fini = $this->ligneFacture(['produit_id' => $produit, 'prix_unitaire' => 50000, 'designation' => 'Plaque']);
        $facture = $this->factureComptable([$fini, $this->ligneFacture(['prix_unitaire' => 20000, 'designation' => 'Pose'])]);

        $lignes = $this->lignes($this->ecritureDe('fact_document', $facture->id, 'emission'));
        $this->assertSame([0, 50000], $lignes['702']);
        $this->assertSame([0, 20000], $lignes['706']);
    }

    public function test_paiement_partiel_debit_tresorerie_du_mode_credit_client_et_rejouer_ne_double_pas()
    {
        $facture = $this->factureComptable();
        $p1 = $this->payerFacture($facture, 50000, 'mobile_money');
        $p2 = $this->payerFacture($facture->fresh(), 30000, 'especes');

        $e1 = $this->ecritureDe('fact_paiement', $p1->id, 'encaissement');
        $e2 = $this->ecritureDe('fact_paiement', $p2->id, 'encaissement');
        $this->assertSame(['551' => [50000, 0], '4111' => [0, 50000]], $this->lignes($e1));
        $this->assertSame('MM', $e1->journal->code);
        $this->assertSame(['5711' => [30000, 0], '4111' => [0, 30000]], $this->lignes($e2));
        $this->assertSame('CA', $e2->journal->code);
        $this->assertSame(38000, $this->solde('4111'));

        // Rejouer les événements (observer, commande de rattrapage) ne crée aucun doublon.
        $avant = Ecriture::count();
        $compta = app(\App\Services\Compta\Comptabilisation::class);
        $compta->document($facture->fresh());
        $compta->paiement($p1);
        $this->artisan('compta:generer')->assertExitCode(0);
        $this->assertSame($avant, Ecriture::count());
    }

    public function test_avoir_contrepasse_la_vente()
    {
        $facture = $this->factureComptable();
        $avoir = app(InvoiceFactory::class)->avoirDepuisFacture($facture, null, 'Erreur de commande', null);
        $avoir = app(DocumentService::class)->emettre($avoir, null);

        $e = $this->ecritureDe('fact_document', $avoir->id, 'emission');
        $this->assertSame(['4111' => [0, 118000], '706' => [100000, 0], '4431' => [18000, 0]], $this->lignes($e));
        $this->assertSame(0, $this->solde('4111'));
        $this->assertSame(0, $this->solde('706'));
        $this->assertSame(0, $this->solde('4431'));
    }

    public function test_reception_d_achat_debit_stock_credit_fournisseur_sans_tva_par_defaut()
    {
        $e = $this->recevoirBon(null);

        $this->assertSame(Ecriture::VALIDEE, $e->statut);
        $this->assertSame('AC', $e->journal->code);
        $this->assertSame(['321' => [30000, 0], '4011' => [0, 30000]], $this->lignes($e));
        $this->assertSame('fournisseur', $e->lignes()->where('credit', '>', 0)->first()->tiers_type);
    }

    public function test_reception_d_achat_avec_tva_recuperable_si_le_bon_en_porte()
    {
        $e = $this->recevoirBon('18');

        $this->assertSame(['321' => [30000, 0], '4452' => [5400, 0], '4011' => [0, 35400]], $this->lignes($e));
    }

    public function test_compte_manquant_laisse_un_brouillon_avec_message_sans_casser_la_facture()
    {
        Compte::where('code', '4431')->delete();

        $facture = $this->factureComptable();

        $this->assertSame('emise', $facture->fresh()->statut, 'La facture est émise malgré l’erreur de comptabilisation.');
        $e = $this->ecritureDe('fact_document', $facture->id, 'emission');
        $this->assertSame(Ecriture::BROUILLON, $e->statut);
        $this->assertStringContainsString('4431', $e->message);
        $this->assertNull($e->numero);

        // Après création du compte, la commande de rattrapage valide le brouillon (sans doublon).
        Compte::create(['code' => '4431', 'libelle' => 'T.V.A. facturée sur ventes', 'classe' => 4, 'niveau' => 3, 'source' => 'syscohada']);
        $this->artisan('compta:generer')->assertExitCode(0);
        $this->assertSame(Ecriture::VALIDEE, $e->fresh()->statut);
        $this->assertSame(1, Ecriture::where('source_type', 'fact_document')->where('source_id', $facture->id)->count());
    }

    public function test_mode_de_paiement_sans_compte_configure_reste_en_brouillon()
    {
        $facture = $this->factureComptable();
        $p = $this->payerFacture($facture, 10000, 'autre');

        $e = $this->ecritureDe('fact_paiement', $p->id, 'encaissement');
        $this->assertSame(Ecriture::BROUILLON, $e->statut);
        $this->assertStringContainsString('Autre', $e->message);
    }

    public function test_une_erreur_de_comptabilisation_ne_bloque_jamais_la_facture()
    {
        $this->mock(\App\Services\Compta\PostingService::class)->shouldReceive('poster')->andThrow(new \RuntimeException('panne simulée'));
        \Illuminate\Support\Facades\Log::spy();

        $facture = $this->factureComptable();

        $this->assertSame('emise', $facture->fresh()->statut);
        $this->assertSame(0, Ecriture::count());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('error')->with('compta.comptabilisation', \Mockery::on(fn ($c) => $c['message'] === 'panne simulée'))->once();
    }

    public function test_un_document_hors_exercice_ouvert_attend_en_brouillon_avec_un_message_clair()
    {
        $this->exercice();
        $facture = $this->factureComptable();
        $paiement = app(PaymentService::class)->enregistrer($facture, ['montant' => 1000, 'date_paiement' => today()->subYears(2)->toDateString(), 'mode' => 'virement'], null);

        $e = $this->ecritureDe('fact_paiement', $paiement->id, 'encaissement');
        $this->assertSame(Ecriture::BROUILLON, $e->statut);
        $this->assertStringContainsString('Aucun exercice ouvert', $e->message);
        $this->assertNull($e->exercice_id);
    }

    public function test_l_exercice_de_l_annee_est_cree_automatiquement_sur_une_installation_vierge()
    {
        $this->assertSame(0, Exercice::count());
        $facture = $this->factureComptable();

        $this->assertSame(1, Exercice::count());
        $this->assertSame(today()->year, Exercice::first()->date_debut->year);
        $this->assertSame(12, Exercice::first()->periodes()->count());
        $this->assertSame(Ecriture::VALIDEE, $this->ecritureDe('fact_document', $facture->id, 'emission')->statut);
    }

    public function test_paiement_supprime_est_extourne()
    {
        $facture = $this->factureComptable();
        $p = $this->payerFacture($facture, 20000, 'especes');
        $this->assertSame(20000, $this->solde('5711'));

        app(PaymentService::class)->supprimer($p, null);

        $this->assertSame(0, $this->solde('5711'));
        $this->assertSame(118000, $this->solde('4111'));
        $this->assertSame(1, Ecriture::whereNotNull('extourne_de_id')->count());
    }

    public function test_depense_de_caisse_attend_la_precision_de_la_nature_puis_se_valide()
    {
        $session = $this->ouvrirCaisse();
        $mouvement = app(CashSessionService::class)->mouvement($session, $this->caissier, MouvementCaisse::DEPENSE, 5000, 'Transport livraison', 'T-1');

        $e = $this->ecritureDe('caisse_mouvement', $mouvement->id, 'mouvement');
        $this->assertSame(Ecriture::BROUILLON, $e->statut);
        $this->assertStringContainsString('Précisez la nature', $e->message);

        // L'utilisateur choisit le compte de charge puis valide : le rattrapage ne réécrase pas son choix.
        $service = app(\App\Services\Compta\JournalEntryService::class);
        $lignes = $e->lignes()->get()->map(fn ($l) => ['compte_id' => $l->compte_id, 'debit' => $l->debit, 'credit' => $l->credit, 'libelle' => $l->libelle])->all();
        $lignes[0]['compte_id'] = Compte::where('code', '6241')->value('id');
        $service->modifierBrouillon($e, ['journal' => 'CA', 'date_ecriture' => $e->date_ecriture, 'libelle' => $e->libelle], $lignes, null);
        $service->valider($e->fresh(), null);
        $this->artisan('compta:generer')->assertExitCode(0);

        $this->assertSame(5000, $this->solde('6241'));
        $this->assertSame(-5000, $this->solde('5711'));
    }

    public function test_cloture_de_caisse_comptabilise_l_ecart()
    {
        $session = $this->ouvrirCaisse('atelier', 10000);
        $cloturee = app(CashSessionService::class)->cloturer($session, $this->caissier, 9700, null);

        $e = $this->ecritureDe('caisse_session', $cloturee->id, 'cloture');
        $this->assertSame(Ecriture::VALIDEE, $e->statut);
        $this->assertSame(['6588' => [300, 0], '5711' => [0, 300]], $this->lignes($e));
    }

    public function test_une_vente_de_caisse_est_comptabilisee_via_sa_facture_et_ses_paiements_et_la_balance_est_equilibree()
    {
        $session = $this->ouvrirCaisse();
        $this->valider($this->charge($session, [$this->ligne($this->produit(10000))], [['mode' => 'especes', 'montant' => 12000]]));

        $this->assertSame(0, $this->solde('4111'), 'Le client de passage a payé comptant.');
        $this->assertSame(11800, $this->solde('5711'));
        $totaux = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->where('e.statut', 'validee')->selectRaw('SUM(l.debit) d, SUM(l.credit) c')->first();
        $this->assertSame((int) $totaux->d, (int) $totaux->c);
        $this->assertGreaterThan(0, (int) $totaux->d);
    }

    public function test_la_commande_generer_rattrape_les_documents_existants_sans_doublon()
    {
        \App\Services\Compta\Comptabilisation::reinitialiser();
        config(['compta.automatique' => false]);
        $facture = $this->factureComptable();
        $paiement = $this->payerFacture($facture, 118000, 'virement');
        $this->assertSame(0, Ecriture::count());

        config(['compta.automatique' => true]);
        \App\Services\Compta\Comptabilisation::reinitialiser();
        $this->artisan('compta:generer', ['--depuis' => today()->subDay()->toDateString()])->assertExitCode(0);
        $this->artisan('compta:generer')->assertExitCode(0);

        $this->assertSame(2, Ecriture::count());
        $this->assertSame(0, $this->solde('4111'));
        $this->assertSame(118000, $this->solde('521'));
    }

    public function test_la_commande_refuse_une_date_invalide()
    {
        $this->artisan('compta:generer', ['--depuis' => '15/02/2026'])->assertExitCode(1);
    }

    /** Bon de commande de 10 unités à 3 000 FCFA, reçu en totalité ; retourne l'écriture de réception. */
    private function recevoirBon(?string $tva): Ecriture
    {
        $article = $this->article(['type' => 'matiere_premiere']);
        $fournisseur = $this->fournisseur('Quincaillerie du Port');
        $service = app(PurchaseOrderService::class);
        $bon = $service->enregistrer(null, ['fournisseur_id' => $fournisseur->id, 'emplacement_id' => $this->atelier()->id, 'tva_taux' => $tva], [['article_id' => $article->id, 'quantite' => '10', 'prix_unitaire' => 3000]], null);
        $bon = $service->emettre($bon);
        $mouvements = $service->recevoir($bon, [$bon->lignes()->first()->id => '10'], $this->atelier()->id, null);

        return $this->ecritureDe('stock_mouvement', $mouvements[0]->id, 'reception');
    }
}
