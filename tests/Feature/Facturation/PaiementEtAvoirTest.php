<?php

namespace Tests\Feature\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Facturation\PaymentService;

class PaiementEtAvoirTest extends FacturationTestCase
{
    private function payer(Document $facture, int $montant, string $mode = 'mobile_money'): void
    {
        app(PaymentService::class)->enregistrer($facture, ['montant' => $montant, 'date_paiement' => today()->toDateString(), 'mode' => $mode, 'reference' => 'REF-1'], null);
    }

    public function test_paiement_partiel_puis_solde_met_a_jour_statut_et_solde()
    {
        $facture = $this->factureEmise(); // 118 000 FCFA TTC
        $this->assertSame(118000, $facture->solde());

        $this->payer($facture, 50000);
        $facture = $facture->fresh();
        $this->assertSame('partiellement_payee', $facture->statut);
        $this->assertSame(50000, $facture->montant_paye);
        $this->assertSame(68000, $facture->solde());

        $this->payer($facture, 68000, 'virement');
        $facture = $facture->fresh();
        $this->assertSame('payee', $facture->statut);
        $this->assertSame(0, $facture->solde());
    }

    public function test_le_sur_paiement_est_refuse()
    {
        $facture = $this->factureEmise();
        $this->payer($facture, 100000);

        try {
            $this->payer($facture->fresh(), 18001);
            $this->fail('Un sur-paiement a été accepté.');
        } catch (FacturationException $e) {
            $this->assertStringContainsString('dépasse le solde', $e->getMessage());
        }
        $this->assertSame(100000, $facture->fresh()->montant_paye);
        $this->assertSame(1, $facture->paiements()->count());
    }

    public function test_montant_nul_negatif_ou_mode_inconnu_refuse()
    {
        $facture = $this->factureEmise();
        foreach ([[0, 'especes'], [-5, 'especes'], [1000, 'bitcoin']] as [$montant, $mode]) {
            try {
                $this->payer($facture, $montant, $mode);
                $this->fail('Paiement invalide accepté.');
            } catch (FacturationException) {
            }
        }
        $this->assertSame(0, $facture->paiements()->count());
    }

    public function test_un_paiement_exige_une_facture_emise()
    {
        $this->expectException(FacturationException::class);
        $this->payer($this->brouillon(), 1000);
    }

    public function test_supprimer_un_paiement_recalcule_le_statut()
    {
        $facture = $this->factureEmise();
        $this->payer($facture, 118000);
        $this->assertSame('payee', $facture->fresh()->statut);

        app(PaymentService::class)->supprimer($facture->paiements()->first(), null);

        $this->assertSame('emise', $facture->fresh()->statut);
        $this->assertSame(0, $facture->fresh()->montant_paye);
        $this->assertContains('paiement_supprime', $facture->journal()->pluck('action')->all());
    }

    public function test_avoir_total_annule_la_facture_et_la_reference()
    {
        $facture = $this->factureEmise();
        $service = app(DocumentService::class);

        $avoir = app(InvoiceFactory::class)->avoirDepuisFacture($facture, null, 'Commande annulée', null);
        $this->assertTrue($avoir->estBrouillon());
        $this->assertSame($facture->id, $avoir->parent_id);
        $this->assertSame(118000, $avoir->total_ttc);

        $avoir = $service->emettre($avoir, null);
        $this->assertStringStartsWith('AV-', $avoir->numero);
        $this->assertSame('emis', $avoir->statut);
        $this->assertSame('annulee', $facture->fresh()->statut);
        $this->assertSame(118000, $facture->fresh()->montant_avoirs);
        $this->assertSame(0, $facture->fresh()->solde());
        $this->assertSame($facture->numero, $avoir->parent->numero);
    }

    public function test_avoir_partiel_reduit_le_solde_et_permet_un_second_avoir()
    {
        $facture = $this->factureEmise([$this->ligne(['designation' => 'Panneau', 'quantite' => '4', 'prix_unitaire' => 25000])]); // 100 000 HT, 118 000 TTC
        $ligne = $facture->lignes->first();
        $factory = app(InvoiceFactory::class);
        $service = app(DocumentService::class);

        $avoir1 = $service->emettre($factory->avoirDepuisFacture($facture, [$ligne->id => '1'], 'Un panneau défectueux', null), null);
        $this->assertSame(29500, $avoir1->total_ttc);
        $facture = $facture->fresh();
        $this->assertSame('emise', $facture->statut);
        $this->assertSame(88500, $facture->solde());

        // Le restant créditable est de 3 : en demander 4 est refusé.
        try {
            $factory->avoirDepuisFacture($facture, [$ligne->id => '4'], 'Trop', null);
            $this->fail('Avoir supérieur au restant accepté.');
        } catch (FacturationException $e) {
            $this->assertStringContainsString('dépasse le restant', $e->getMessage());
        }

        $avoir2 = $service->emettre($factory->avoirDepuisFacture($facture, null, 'Solde annulé', null), null);
        $this->assertSame(88500, $avoir2->total_ttc);
        $this->assertSame('annulee', $facture->fresh()->statut);
    }

    public function test_avoir_sur_facture_payee_laisse_un_trop_percu_visible()
    {
        $facture = $this->factureEmise();
        $this->payer($facture, 118000);
        $avoir = app(DocumentService::class)->emettre(app(InvoiceFactory::class)->avoirDepuisFacture($facture->fresh(), null, 'Retour', null), null);

        $facture = $facture->fresh();
        $this->assertSame('annulee', $facture->statut);
        $this->assertSame(-118000, $facture->solde()); // trop-perçu à rembourser
        $this->assertSame(118000, $avoir->total_ttc);
        $this->expectException(FacturationException::class);
        $this->payer($facture, 1000); // plus aucun paiement sur une facture annulée
    }

    public function test_avoir_exige_motif_et_facture_emise()
    {
        $factory = app(InvoiceFactory::class);
        try {
            $factory->avoirDepuisFacture($this->factureEmise(), null, '  ', null);
            $this->fail('Avoir sans motif accepté.');
        } catch (FacturationException) {
        }
        $this->expectException(FacturationException::class);
        $factory->avoirDepuisFacture($this->brouillon(), null, 'Motif', null);
    }

    public function test_deux_brouillons_d_avoir_ne_peuvent_pas_crediter_deux_fois_les_memes_quantites()
    {
        $facture = $this->factureEmise();
        $factory = app(InvoiceFactory::class);
        $factory->avoirDepuisFacture($facture, null, 'A', null);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('Aucune quantité à créditer');
        $factory->avoirDepuisFacture($facture, null, 'B', null);
    }
}
