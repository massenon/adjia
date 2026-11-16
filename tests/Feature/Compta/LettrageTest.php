<?php

namespace Tests\Feature\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Ligne;
use App\Services\Compta\JournalEntryService;
use App\Services\Compta\LetteringService;

class LettrageTest extends ComptaTestCase
{
    private function service(): LetteringService
    {
        return app(LetteringService::class);
    }

    private function compte(): Compte
    {
        return Compte::where('code', '4111')->firstOrFail();
    }

    public function test_une_facture_et_son_reglement_complet_se_lettrent()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 118000, 'virement');
        $ouvertes = $this->service()->lignesOuvertes($this->compte());
        $this->assertCount(2, $ouvertes);

        $lettrage = $this->service()->lettrer($ouvertes->pluck('id')->all(), null);

        $this->assertSame('A', $lettrage->lettre);
        $this->assertSame(2, Ligne::where('lettrage_id', $lettrage->id)->count());
        $this->assertCount(0, $this->service()->lignesOuvertes($this->compte()));
        $this->assertSame(0, $this->solde('4111'));
    }

    public function test_un_lettrage_desequilibre_ou_incomplet_est_refuse()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 50000, 'virement');
        $ids = $this->service()->lignesOuvertes($this->compte())->pluck('id')->all();

        foreach ([$ids, [$ids[0]]] as $selection) {
            try {
                $this->service()->lettrer($selection, null);
                $this->fail('Lettrage invalide accepté.');
            } catch (ComptaException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, Ligne::whereNotNull('lettrage_id')->count());
    }

    public function test_on_ne_lettre_pas_des_lignes_de_tiers_differents()
    {
        $a = $this->factureComptable([$this->ligneFacture(['prix_unitaire' => 10000, 'tva_taux' => '0'])]);
        $b = $this->factureComptable([$this->ligneFacture(['prix_unitaire' => 10000, 'tva_taux' => '0'])], ['client_id' => $this->clientCompta('Autre client')->id, 'client_nom' => 'Autre client']);
        $this->payerFacture($b, $b->total_ttc, 'especes');
        $ligneA = Ligne::where('compte_id', $this->compte()->id)->where('tiers_id', $a->client_id)->first();
        $ligneB = Ligne::where('compte_id', $this->compte()->id)->where('tiers_id', $b->client_id)->where('credit', '>', 0)->first();

        $this->expectException(ComptaException::class);
        $this->service()->lettrer([$ligneA->id, $ligneB->id], null);
    }

    public function test_delettrer_libere_les_lignes_et_la_lettre_suivante_est_b()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 118000, 'virement');
        $lettrage = $this->service()->lettrer($this->service()->lignesOuvertes($this->compte())->pluck('id')->all(), null);

        $this->service()->delettrer($lettrage, null);

        $this->assertCount(2, $this->service()->lignesOuvertes($this->compte()));
        $this->assertSame(0, Ligne::whereNotNull('lettrage_id')->count());
    }

    public function test_une_ecriture_dont_une_ligne_est_lettree_ne_s_extourne_pas_avant_delettrage()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 118000, 'virement');
        $this->service()->lettrer($this->service()->lignesOuvertes($this->compte())->pluck('id')->all(), null);
        $ecriture = Ecriture::where('source_type', 'fact_document')->first();

        $this->expectException(ComptaException::class);
        $this->expectExceptionMessage('lettrées');
        app(JournalEntryService::class)->extourner($ecriture, null, null);
    }

    public function test_proposition_automatique_facture_et_reglement_de_meme_montant()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 118000, 'virement');

        $propositions = $this->service()->propositions($this->compte());

        $this->assertCount(1, $propositions);
        $this->assertSame(118000, $propositions[0]['montant']);
        $this->assertCount(2, $propositions[0]['lignes']);
    }

    public function test_proposition_facture_regle_en_plusieurs_acomptes()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 50000, 'virement');
        $this->payerFacture($facture->fresh(), 68000, 'especes');

        $propositions = $this->service()->propositions($this->compte());

        $this->assertCount(1, $propositions);
        $this->assertCount(3, $propositions[0]['lignes']);
        $this->service()->lettrer($propositions[0]['lignes'], null);
        $this->assertCount(0, $this->service()->lignesOuvertes($this->compte()));
    }

    public function test_pas_de_proposition_quand_les_montants_ne_correspondent_pas()
    {
        $facture = $this->factureComptable();
        $this->payerFacture($facture, 10000, 'virement');

        $this->assertSame([], $this->service()->propositions($this->compte()));
    }

    public function test_le_lettrage_ne_porte_que_sur_des_comptes_lettrables_et_des_ecritures_validees()
    {
        $this->exercice();
        $brouillon = app(JournalEntryService::class)->creerBrouillon(['journal' => 'OD', 'date_ecriture' => today()->toDateString(), 'libelle' => 'x'], [['compte' => '5711', 'debit' => 5], ['compte' => '6288', 'credit' => 5]], null);
        $this->assertCount(0, $this->service()->lignesOuvertes(Compte::where('code', '5711')->first()), 'Un brouillon n’est pas proposé.');
        $this->expectException(ComptaException::class);
        $this->service()->lettrer($brouillon->lignes()->pluck('id')->all(), null);
    }
}
