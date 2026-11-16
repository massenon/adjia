<?php

namespace Tests\Feature\Facturation;

use App\Exceptions\Facturation\DocumentImmuableException;
use App\Exceptions\Facturation\FacturationException;
use App\Models\Facturation\Document;
use App\Models\Facturation\JournalEntry;
use App\Models\Facturation\Ligne;
use App\Services\Facturation\DocumentService;

class ImmutabiliteTest extends FacturationTestCase
{
    public function test_les_totaux_sont_calcules_cote_serveur_en_entiers()
    {
        $d = $this->brouillon(Document::FACTURE, [$this->ligne(['quantite' => '3', 'prix_unitaire' => 1500, 'remise' => '10'])]);

        $this->assertSame(4050, $d->total_ht);
        $this->assertSame(729, $d->total_tva);
        $this->assertSame(4779, $d->total_ttc);
        $this->assertSame(450, $d->remise_total);
        $this->assertSame(4050, $d->lignes->first()->total_ht);
    }

    public function test_un_brouillon_reste_modifiable_et_supprimable()
    {
        $d = $this->brouillon();
        app(DocumentService::class)->enregistrer($d, 'facture', ['client_nom' => 'Autre nom'], [$this->ligne(['prix_unitaire' => 200000])], null);

        $this->assertSame('Autre nom', $d->fresh()->client_nom);
        $this->assertSame(236000, $d->fresh()->total_ttc);
        $this->assertCount(1, $d->fresh()->lignes);

        app(DocumentService::class)->supprimerBrouillon($d);
        $this->assertDatabaseMissing('fact_documents', ['id' => $d->id]);
        $this->assertDatabaseMissing('fact_lignes', ['document_id' => $d->id]);
    }

    public function test_une_facture_emise_ne_peut_plus_etre_modifiee()
    {
        $facture = $this->factureEmise();
        $this->assertSame('emise', $facture->statut);
        $this->assertSame(118000, $facture->total_ttc);

        foreach (['client_nom' => 'Pirate', 'total_ttc' => 1, 'numero' => 'FAC-0000', 'date_echeance' => '2030-01-01', 'conditions' => 'x'] as $champ => $valeur) {
            try {
                $facture->fresh()->update([$champ => $valeur]);
                $this->fail("Le champ $champ a pu être modifié.");
            } catch (DocumentImmuableException) {
                $this->assertNotSame($valeur, $facture->fresh()->{$champ});
            }
        }
        $this->assertSame('Client Test', $facture->fresh()->client_nom);
    }

    public function test_une_facture_emise_ne_peut_pas_etre_supprimee()
    {
        $facture = $this->factureEmise();

        $this->expectException(DocumentImmuableException::class);
        $facture->delete();
    }

    public function test_les_lignes_d_un_document_emis_sont_figees()
    {
        $facture = $this->factureEmise();
        $ligne = $facture->lignes->first();

        try {
            $ligne->update(['prix_unitaire' => 1]);
            $this->fail('La ligne a été modifiée.');
        } catch (DocumentImmuableException) {
        }
        try {
            $ligne->delete();
            $this->fail('La ligne a été supprimée.');
        } catch (DocumentImmuableException) {
        }
        try {
            Ligne::create(['document_id' => $facture->id, 'designation' => 'Ajout', 'quantite' => 1, 'prix_unitaire' => 5, 'total_ht' => 5]);
            $this->fail('Une ligne a été ajoutée.');
        } catch (DocumentImmuableException) {
        }
        try {
            app(DocumentService::class)->enregistrer($facture, 'facture', ['client_nom' => 'X'], [$this->ligne()], null);
            $this->fail('Le service a modifié un document émis.');
        } catch (FacturationException) {
        }

        $this->assertSame(1, $facture->fresh()->lignes()->count());
        $this->assertSame(100000, $facture->fresh()->lignes->first()->prix_unitaire);
    }

    public function test_un_document_emis_ne_peut_pas_etre_emis_deux_fois()
    {
        $facture = $this->factureEmise();

        $this->expectException(FacturationException::class);
        app(DocumentService::class)->emettre($facture, null);
    }

    public function test_les_parametres_societe_sont_figes_a_l_emission()
    {
        $this->parametres(['raison_sociale' => 'ADJIA Test', 'ifu' => '1234567890123', 'tva_active' => '1']);
        $facture = $this->factureEmise();
        $this->parametres(['raison_sociale' => 'Nom modifié', 'ifu' => '9999999999999']);

        $this->assertSame('ADJIA Test', $facture->fresh()->societe['raison_sociale']);
        $this->assertSame('1234567890123', $facture->fresh()->societe['ifu']);
    }

    public function test_emission_sans_ligne_ou_avec_total_nul_refusee()
    {
        $service = app(DocumentService::class);
        $gratuit = $this->brouillon(Document::FACTURE, [$this->ligne(['prix_unitaire' => 0])]);

        try {
            $service->emettre($gratuit, null);
            $this->fail('Une facture à zéro a été émise.');
        } catch (FacturationException $e) {
            $this->assertStringContainsString('supérieur à zéro', $e->getMessage());
        }
        $this->assertNull($gratuit->fresh()->numero);

        $this->expectException(FacturationException::class);
        $service->enregistrer(null, 'facture', ['client_nom' => 'X'], [], null);
    }

    public function test_sans_tva_le_document_est_emis_sans_tva()
    {
        $this->parametres(['tva_active' => '0', 'mention_sans_tva' => 'TVA non applicable']);
        $facture = $this->factureEmise([$this->ligne(['tva_taux' => '18'])]);

        $this->assertFalse($facture->tva_active);
        $this->assertSame(0, $facture->total_tva);
        $this->assertSame(100000, $facture->total_ttc);
        $this->assertStringContainsString('TVA non applicable', $facture->mentions);
    }

    public function test_le_journal_est_en_lecture_seule_et_trace_les_actions()
    {
        $facture = $this->factureEmise();
        $actions = $facture->journal()->pluck('action')->all();
        $this->assertContains('creation', $actions);
        $this->assertContains('emission', $actions);

        $this->expectException(DocumentImmuableException::class);
        JournalEntry::first()->update(['details' => 'falsifié']);
    }

    public function test_les_champs_de_facturation_normalisee_restent_vides()
    {
        $facture = $this->factureEmise();

        $this->assertNull($facture->mecef_numero);
        $this->assertNull($facture->mecef_code);
        $this->assertNull($facture->mecef_nim);
        $this->assertNull($facture->mecef_qr);
    }
}
